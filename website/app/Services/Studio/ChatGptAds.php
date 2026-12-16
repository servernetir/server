<?php

namespace App\Services\Studio;

use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * One privately approved advertiser per console customer. No user-supplied keys,
 * endpoint overrides, activation, credit, wallet or chat history access.
 */
final class ChatGptAds
{
    private const API = 'https://api.ads.openai.com/v1';

    private function __construct(
        private readonly int $customer,
        #[\SensitiveParameter] private readonly array $grant,
    ) {}

    public static function forCustomer(Customer $customer): ?self
    {
        if (! $customer->isActive() || Setting::get('ads_partner_enabled') !== '1') {
            return null;
        }
        try {
            $id = (int) $customer->getKey();
            $grant = json_decode(Setting::getSecret('ads_account_'.$id) ?? '', true, 12, JSON_THROW_ON_ERROR);
            if (! is_array($grant) || ($grant['client'] ?? 0) !== $id || $id <= 0
                || ! is_int($grant['valid_until'] ?? null) || $grant['valid_until'] <= time()
                || ($grant['permission'] ?? '') !== 'paused_review'
                || ! preg_match('/^adacct_[A-Za-z0-9_-]+$/D', $grant['account'] ?? '')
                || ! preg_match('/^[A-Z]{3}$/D', $grant['currency'] ?? '')
                || ! in_array($grant['timezone'] ?? '', timezone_identifiers_list(), true)
                || ! is_int($grant['minimum'] ?? null) || $grant['minimum'] < 1
                || ! is_int($grant['maximum'] ?? null) || $grant['maximum'] < $grant['minimum']
                || $grant['maximum'] > 1000000000
                || ($grant['currency'] === 'USD' && $grant['minimum'] < 25)
                || ! is_array($grant['countries'] ?? null) || ! array_is_list($grant['countries']) || ! $grant['countries']
                || ! preg_match('/^[!-~]{12,512}$/D', $grant['key'] ?? '')) {
                return null;
            }
            foreach (['agreement_ref','vetting_ref','authorization_ref','legal_name','host'] as $name) {
                if (! is_string($grant[$name] ?? null) || trim($grant[$name]) === '') return null;
            }
            foreach ($grant['countries'] as $country) {
                if (! is_string($country) || ! preg_match('/^[A-Z]{2}$/D', $country)) return null;
            }
            if (! str_contains($grant['host'], '.') || filter_var($grant['host'], FILTER_VALIDATE_IP)
                || ! filter_var($grant['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) return null;

            return new self($id, $grant);
        } catch (Throwable) {
            return null;
        }
    }

    public function options(): array
    {
        return array_intersect_key($this->grant, array_flip(['host','countries','minimum','maximum','currency','timezone']));
    }

    public function binding(): string
    {
        return hash_hmac('sha256', $this->storageKey().json_encode($this->options(), JSON_THROW_ON_ERROR), config('app.key'));
    }

    private function remote(string $path, ?array $payload = null, ?string $operation = null): array
    {
        if ($this->grant['valid_until'] <= time()) throw new RuntimeException('grant_expired');
        $request = Http::acceptJson()->asJson()->withToken($this->grant['key'])
            ->withoutRedirecting()->connectTimeout(3)->timeout(9);
        if ($operation !== null) $request = $request->withHeaders(['Idempotency-Key' => $operation]);
        try {
            $response = $payload === null ? $request->get(self::API.$path) : $request->post(self::API.$path, $payload);
            if ($response->successful() && is_array($response->json())) return $response->json();
        } catch (Throwable) {
            // Never propagate provider messages, headers or authentication material.
        }
        throw new RuntimeException('provider_unavailable');
    }

    private function requireReady(): void
    {
        $account = $this->remote('/ad_account');
        $verified = ($account['id'] ?? null) === $this->grant['account']
            && ($account['legal_name'] ?? null) === $this->grant['legal_name']
            && ($account['currency_code'] ?? null) === $this->grant['currency']
            && ($account['timezone'] ?? null) === $this->grant['timezone']
            && $this->brandUrl($account['url'] ?? '')
            && ($account['status'] ?? '') === 'active'
            && ($account['review']['status'] ?? '') === 'approved'
            && (! array_key_exists('account_integrity_review', $account)
                || ($account['account_integrity_review']['review']['status'] ?? '') === 'approved');
        if (! $verified) throw new RuntimeException('account_check');
    }

    private function brandUrl(string $url): bool
    {
        $parts = parse_url($url);
        return filter_var($url, FILTER_VALIDATE_URL) && ($parts['scheme'] ?? '') === 'https'
            && strtolower($parts['host'] ?? '') === $this->grant['host']
            && ! isset($parts['port']) && ! isset($parts['user']) && ! isset($parts['pass'])
            && ! str_contains($url, chr(92)) && ! preg_match('/[\x00-\x20\x7f]/', $url);
    }

    public function validate(array $input): array
    {
        $fields = [
            'binding' => ['required','string',Rule::in([$this->binding()])],
            'name' => ['required','string','max:70'],
            'title' => ['required','string','min:3','max:50'],
            'body' => ['required','string','max:100'],
            'image' => ['required','string','max:2048'],
            'url' => ['required','string','max:2048'],
            'hints' => ['required','string','max:9000'],
            'country' => ['required','string',Rule::in($this->grant['countries'])],
            'budget' => ['required','integer','min:'.$this->grant['minimum'],'max:'.$this->grant['maximum']],
            'consent' => ['accepted'],
        ];
        unset($input['_token']);
        if (array_diff_key($input, $fields)) throw ValidationException::withMessages(['form' => __('validation.invalid')]);
        $data = Validator::make($input, $fields)->validate();
        foreach (['url','image'] as $field) {
            if (! $this->brandUrl($data[$field])) throw ValidationException::withMessages([$field => __('validation.url')]);
        }
        $hints = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/u', $data['hints'])), 'strlen')));
        if (! $hints || count($hints) > 100 || max(array_map('mb_strlen', $hints)) > 90) {
            throw ValidationException::withMessages(['hints' => __('validation.invalid')]);
        }
        $data['hints'] = $hints;
        $data['budget'] = (int) $data['budget'];
        unset($data['consent'], $data['binding']);
        ksort($data);
        return $data;
    }

    private function storageKey(): string
    {
        return 'chatgpt-ads/'.$this->customer.'/'.hash('sha256', $this->grant['account']).'/';
    }

    private function save(string $path, array $state): void
    {
        if (! Storage::disk('local')->put($path, Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR)))) {
            throw new RuntimeException('receipt_unavailable');
        }
    }

    private function read(string $path): array
    {
        return json_decode(Crypt::decryptString(Storage::disk('local')->get($path)), true, 8, JSON_THROW_ON_ERROR);
    }

    private function checkedId(array $object, string $field = 'id'): string
    {
        $value = $object[$field] ?? null;
        if (! is_string($value) || ! preg_match('/^[a-zA-Z0-9_-]{1,200}$/D', $value)
            || ($field === 'id' && (($object['status'] ?? '') !== 'paused'
                || ($object['geographic_targeting_blocked'] ?? false)
                || ($object['advertiser_phone_verification_required'] ?? false)))) {
            throw new RuntimeException('verify_result');
        }
        return $value;
    }

    /** Save intent before every outbound write. Ambiguous operations are never replayed automatically. */
    public function submit(array $input): array
    {
        $plan = $this->validate($input);
        $key = hash('sha256', $this->storageKey().json_encode($plan, JSON_THROW_ON_ERROR));
        $path = $this->storageKey().$key;
        $lock = Cache::lock('ads-review-'.$key, 120);
        if (! $lock->get()) throw new RuntimeException('in_progress');
        try {
            if (Storage::disk('local')->exists($path)) return $this->read($path);
            $this->requireReady();
            $state = ['name'=>$plan['name'], 'phase'=>'upload', 'created'=>time()];
            $this->save($path, $state);
            $upload = $this->remote('/upload', ['image_url'=>$plan['image']]);
            $state['file'] = $this->checkedId($upload, 'file_id');
            $state['phase'] = 'campaign';
            $this->save($path, $state);
            $micros = $plan['budget'] * 1000000;
            $campaign = $this->remote('/campaigns', [
                'name'=>$plan['name'], 'status'=>'paused', 'bidding_type'=>'clicks',
                'budget'=>['daily_spend_limit_micros'=>$micros],
                'targeting'=>['locations'=>['countries'=>[$plan['country']]]],
            ], $key.'-campaign');
            $state['campaign'] = $this->checkedId($campaign);
            if (($campaign['budget']['daily_spend_limit_micros'] ?? null) !== $micros
                || ! empty($campaign['targeting']['locations']['include'])
                || ($campaign['targeting']['locations']['countries'] ?? []) !== [$plan['country']]) {
                throw new RuntimeException('verify_result');
            }
            $state['phase'] = 'group';
            $this->save($path, $state);
            $group = $this->remote('/ad_groups', [
                'campaign_id'=>$state['campaign'], 'status'=>'paused', 'name'=>$plan['name'],
                'context_hints'=>$plan['hints'],
                'bidding_config'=>['billing_event_type'=>'click','strategy'=>'maximize_clicks'],
            ], $key.'-group');
            $state['group'] = $this->checkedId($group);
            if (($group['bidding_config']['billing_event_type'] ?? '') !== 'click'
                || ($group['bidding_config']['strategy'] ?? '') !== 'maximize_clicks') {
                throw new RuntimeException('verify_result');
            }
            $state['phase'] = 'ad';
            $this->save($path, $state);
            $ad = $this->remote('/ads', [
                'ad_group_id'=>$state['group'], 'status'=>'paused', 'name'=>$plan['name'],
                'creative'=>['type'=>'chat_card','title'=>$plan['title'],'body'=>$plan['body'],
                    'target_url'=>$plan['url'],'file_id'=>$state['file']],
            ], $key.'-ad');
            $state['ad'] = $this->checkedId($ad);
            $state['phase'] = 'sent';
            $this->save($path, $state);
            return $state;
        } finally {
            $lock->release();
        }
    }

    public function recent(): array
    {
        $records = [];
        foreach (Storage::disk('local')->files($this->storageKey()) as $path) {
            $records[basename($path)] = $this->read($path);
        }
        uasort($records, fn ($a,$b) => $b['created'] <=> $a['created']);
        return array_slice($records, 0, 20, true);
    }

    public function report(string $key): array
    {
        $state = $this->recent()[$key] ?? null;
        if (($state['phase'] ?? '') !== 'sent') throw new RuntimeException('receipt_unavailable');
        $this->requireReady();
        $ad = $this->remote('/ads/'.$state['ad']);
        if (($ad['id'] ?? null) !== $state['ad']) throw new RuntimeException('verify_result');
        $tz = $this->grant['timezone'];
        $today = now($tz)->startOfDay();
        $window = ['type'=>'date_range','since'=>$today->copy()->subDays(30)->toDateString(),
            'until'=>$today->copy()->subDay()->toDateString(),'timezone'=>$tz];
        $query = 'time_granularity=none&time_ranges[]='.rawurlencode(json_encode($window, JSON_THROW_ON_ERROR))
            .'&fields[]=campaign.id&fields[]=campaign.impressions&fields[]=campaign.clicks&fields[]=campaign.spend';
        $report = $this->remote('/campaigns/'.$state['campaign'].'/insights?'.$query);
        $data = $report['data'] ?? null;
        if (! is_array($data) || ! array_is_list($data) || count($data) > 1
            || ($data && ($data[0]['campaign_id'] ?? '') !== $state['campaign'])
            || ($report['count'] ?? count($data)) !== count($data) || ($report['has_more'] ?? false)) {
            throw new RuntimeException('incomplete_report');
        }
        $values = [];
        foreach (['impressions','clicks','spend'] as $metric) {
            $value = $data[0]['campaign_'.$metric] ?? null;
            if ($data && (! is_numeric($value) || $value < 0)) throw new RuntimeException('invalid_metric');
            $values[$metric] = $value;
        }
        return ['name'=>$state['name'],
            'review'=>in_array($ad['review_status'] ?? null, ['approved','in_review','rejected'], true) ? $ad['review_status'] : 'unknown',
            'status'=>in_array($ad['status'] ?? null, ['active','paused'], true) ? $ad['status'] : 'unknown',
            ...$values];
    }
}
