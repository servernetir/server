<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureReceptionDesk;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\PhoneCall;
use App\Models\ReceptionCallNote;
use App\Models\Service;
use App\Models\ServerPart;
use App\Services\Hermes\ReceptionAraz;
use App\Services\Shop\PartFinder;
use App\Services\CloudPhone\CustomerMatcher;
use App\Services\CloudPhone\ReceptionCallRecovery;
use App\Services\CloudPhone\ReceptionRecording;
use App\Services\Dns\HostingDnsStatus;
use App\Services\Finance\Wallet;
use App\Support\CardRedactor;
use App\Support\IranianPhone;
use App\Support\Jalali;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

final class ReceptionDeskController extends Controller
{
    public function __construct(private readonly ReceptionCallRecovery $recovery) {}

    public function login(Request $request)
    {
        // Retire the runtime's legacy staff-login routing hint at the desk boundary.
        Cookie::queue(Cookie::forget('sn_reception_flow', '/admin'));
        $headers = ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow'];
        if (! EnsureReceptionDesk::passed($request)) {
            return response()->view('reception.gate', [], 200, $headers);
        }
        return redirect()->route('reception.index');
    }

    public function gate(Request $request)
    {
        $pin = $request->input('pin');
        if (is_string($pin)) {
            $pin = strtr($pin, array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), str_split('01234567890123456789')));
        }
        $key = 'reception-gate:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['pin' => 'تعداد تلاش بیش از حد است. چند دقیقه دیگر دوباره امتحان کنید.']);
        }
        $hash = DB::table('reception_access_settings')->where('id', 1)->value('password_hash');
        if (! is_string($pin) || ! preg_match('/\A[0-9]{6,12}\z/', $pin) || ! $hash || ! Hash::check($pin, $hash)) {
            RateLimiter::hit($key, 300);
            return back()->withErrors(['pin' => 'رمز میز پذیرش صحیح نیست.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate(true);
        $request->session()->put('reception.gate_version', hash('sha256', $hash));

        return redirect()->route('reception.index');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('reception.login');
    }

    public function changePin(Request $request)
    {
        $data = $request->validate([
            'current_pin' => ['required', 'string', 'regex:/\A[0-9]{6,12}\z/'],
            'new_pin' => ['required', 'string', 'regex:/\A[0-9]{6,12}\z/', 'confirmed', 'different:current_pin'],
        ]);
        $setting = DB::table('reception_access_settings')->where('id', 1);
        $hash = $setting->value('password_hash');
        if (! $hash || ! Hash::check($data['current_pin'], $hash)) {
            return response()->json(['message' => 'رمز فعلی صحیح نیست.'], 422);
        }
        $newHash = Hash::make($data['new_pin']);
        if (! $setting->where('password_hash', $hash)->update(['password_hash' => $newHash, 'updated_at' => now()])) {
            return response()->json(['message' => 'رمز هم‌زمان در نشست دیگری تغییر کرد.'], 409);
        }
        $request->session()->put('reception.gate_version', hash('sha256', $newHash));

        return response()->json(['message' => 'رمز ورود میز پذیرش تغییر کرد.']);
    }

    public function askAraz(Request $request, ReceptionAraz $araz)
    {
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:350']]);
        return response()->json($araz->answer($data['question']))->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request, PartFinder $finder)
    {
        if (! $request->expectsJson() || ! $request->has('part_query')) {
            return response()->view('reception.index');
        }

        $input = $request->validate(['part_query' => ['required', 'string', 'max:60']]);
        $query = PartFinder::normalize($input['part_query']);
        if (mb_strlen($query) < 2) {
            return response()->json(['items' => [], 'total' => 0]);
        }

        $ids = $finder->ids($query, null, null);
        if ($ids === []) {
            return response()->json(['items' => [], 'total' => 0]);
        }
        $first = array_slice($ids, 0, 6);
        $parts = ServerPart::query()->active()->whereIn('id', $first)->get(['id', 'slug', 'category', 'name'])->keyBy('id');
        $items = collect($first)->map(fn ($id) => $parts->get($id))->filter()
            ->map(fn (ServerPart $part) => ['name' => $part->label('fa'), 'category' => $part->category, 'slug' => $part->slug])->values();

        return response()->json(['items' => $items, 'total' => count($ids)]);
    }

    private function extensions(): array
    {
        return array_values(array_unique(array_filter(
            (array) config('reception.extensions', []),
            fn ($value) => is_string($value) && preg_match('/\A[0-9]{8,15}\z/D', $value) === 1,
        )));
    }

    private function ready(): bool
    {
        return $this->extensions() !== [] && Schema::hasTable('phone_calls')
            && Schema::hasTable('reception_call_notes');
    }

    private function calls(): Builder
    {
        // Do not expose outgoing calls, other lines, arbitrary caller lookups, or
        // old customer records to the receptionist.
        return PhoneCall::query()->where('direction', 'incoming')
            ->whereIn('callee_extension', $this->extensions())
            ->where('started_at', '>=', now()->subDays(max(1, min(30, (int) config('reception.history_days', 30)))));
    }

    private function row(PhoneCall $call): array
    {
        $call = $this->recovery->forDesk($call);
        $state = $call->ended_at !== null
            ? ($call->answered === false ? 'missed' : 'ended')
            : (($call->last_event_at ?? $call->started_at)?->lt(now()->subHours(2)) ? 'unknown' : 'incoming');

        return [
            'id' => (int) $call->id,
            'number' => $call->caller_number,
            'state' => $state,
            'ringing' => $state === 'incoming' && $call->started_at?->between(now()->subMinutes(2), now()->addSeconds(10)),
            'match' => $call->match_confidence,
            'started_at' => $call->started_at?->toIso8601String(),
            'ended_at' => $call->ended_at?->toIso8601String(),
            'recording_status' => $call->ended_at ? ReceptionRecording::availability($call) : null,
            // Inbound fallback in CallIngestor is elapsed call time, not talk time.
            'duration_seconds' => $call->duration_seconds,
            'last_event_at' => $call->last_event_at?->toIso8601String(),
        ];
    }

    public function poll()
    {
        if (! $this->ready()) {
            return response()->json(['ready' => false, 'calls' => [], 'message' => 'خط مجاز یا مهاجرت میز پذیرش هنوز آماده نیست.']);
        }

        // Include unfinished recent calls, then the latest records. Never infer
        // a missed call just because Ended has not arrived.
        $calls = $this->calls()->orderByDesc('started_at')->orderByDesc('id')->limit(40)->get();

        return response()->json(['ready' => true, 'server_time' => now()->toIso8601String(), 'calls' => $calls->map(fn (PhoneCall $call) => $this->row($call))->values()]);
    }

    public function history(Request $request, ReceptionRecording $recordings)
    {
        abort_unless($this->ready(), 503);
        $validated = $request->validate(['page' => ['sometimes', 'integer', 'min:1', 'max:1000']]);
        $page = (int) ($validated['page'] ?? 1);
        $rows = $this->calls()->orderByDesc('started_at')->orderByDesc('id')->simplePaginate(40, ['*'], 'page', $page);
        if ($request->boolean('recordings')) {
            $recordings->refreshHistory($rows->getCollection()->map(
                fn (PhoneCall $call) => $this->recovery->forDesk($call)
            ));
            $rows->setCollection($rows->getCollection()->fresh());
        }

        return response()->json([
            'calls' => collect($rows->items())->map(fn (PhoneCall $call) => $this->row($call))->values(),
            'page' => $page, 'has_more' => $rows->hasMorePages(),
        ]);
    }

    public function recording(Request $request, string $id, ReceptionRecording $recordings)
    {
        abort_unless($this->ready(), 503);
        $call = $this->recovery->forDesk($this->calls()->whereKey($id)->firstOrFail());
        abort_unless($call->ended_at, 404);
        $record = $recordings->recordingId($call);
        if ($request->boolean('check')) {
            return response()->json(['available' => $record !== null]);
        }
        abort_if($record === null, 404);
        return $recordings->audio($record, $request->header('Range'));
    }

    public function detail(string $id, CustomerMatcher $matcher, Wallet $wallet)
    {
        abort_unless($this->ready(), 503);
        $call = $this->calls()->whereKey($id)->firstOrFail();

        // Re-evaluate the exact match, rather than trusting a stale linkage or
        // showing a probable match. Caller ID still is NOT authentication.
        [$match, $customer] = $this->matchCustomer($call, $matcher);

        $note = ReceptionCallNote::where('call_reference_id', $call->call_reference_id)->first();

        return response()->json([
            'call' => $this->row($call),
            'match' => $customer ? PhoneCall::MATCH_EXACT : ($match['confidence'] === PhoneCall::MATCH_EXACT ? PhoneCall::MATCH_NONE : $match['confidence']),
            'customer' => $customer ? $this->customerCard($customer, $wallet) : null,
            'note' => $note ? $this->noteData($note) : null,
        ]);
    }

    private function matchCustomer(PhoneCall $call, CustomerMatcher $matcher): array
    {
        $match = $matcher->match($call->caller_number);
        $customer = $match['confidence'] === PhoneCall::MATCH_EXACT && $match['customer_id'] !== null
            ? Customer::find($match['customer_id']) : null;

        return [$match, $customer];
    }

    private function visibleServices(Customer $customer)
    {
        return $customer->services()
            ->whereNotIn('id', (array) config('billing.internal_service_ids', []))
            ->whereNotIn('status', Service::DEAD_STATUSES)
            ->where(fn ($query) => $query->whereNull('provision_meta->internal_infrastructure')
                ->orWhere('provision_meta->internal_infrastructure', '!=', true));
    }

    private function hosting(Customer $customer)
    {
        return $this->visibleServices($customer)->whereNull('cloud_plan_id')
            ->whereHas('server', fn ($query) => $query->whereIn('type', ['whm', 'plesk', 'directadmin']));
    }

    public function hostingDns(string $id, string $service, CustomerMatcher $matcher, HostingDnsStatus $dns)
    {
        abort_unless($this->ready(), 503);
        $call = $this->calls()->whereKey($id)->firstOrFail();
        [, $customer] = $this->matchCustomer($call, $matcher);
        abort_unless($customer, 404);
        $hosting = $this->hosting($customer)->with('server:id,type,nameservers')->whereKey($service)
            ->firstOrFail(['id', 'server_id', 'domain', 'provision_status', 'provision_meta']);
        if ($hosting->provision_status !== 'done') {
            return response()->json(['status' => 'pending']);
        }

        return response()->json($dns->check($hosting));
    }

    private function contactName(Customer $customer): array
    {
        $identity = $customer->identityVerification()
            ->where('status', 'verified')->first(['first_name', 'last_name', 'status']);
        $profile = $customer->profiles()->where('is_default', true)->first(['first_name', 'last_name']);
        $contact = $identity && trim($identity->first_name.' '.$identity->last_name) !== '' ? $identity : $profile;
        $name = trim($contact?->first_name.' '.$contact?->last_name);
        $surname = trim((string) $contact?->last_name);
        return [$name, $surname];
    }

    private function customerCard(Customer $customer, Wallet $wallet): array
    {
        [$name, $surname] = $this->contactName($customer);
        $balance = null;
        $available = null;
        try {
            if (Schema::hasTable('credit_ledger')) {
                $balance = $wallet->balanceOf((int) $customer->id, 'IRT');
                $available = $wallet->availableOf((int) $customer->id, 'IRT');
            }
        } catch (\Throwable) {
            // Unavailable is not zero. Do not log account or payment data.
            Log::warning('Reception desk wallet read unavailable.');
        }

        $services = null;
        $moreServices = false;
        if (Schema::hasTable('services')) {
            $rows = $this->visibleServices($customer)
                ->latest('id')->limit(51)->get(['name', 'status', 'next_due_at']);
            $moreServices = $rows->count() > 50;
            $services = $rows->take(50)->map(fn (Service $service) => [
                'name' => (string) $service->name,
                'status' => (string) $service->status,
                'due_at' => $service->next_due_at?->toDateString(),
            ])->values();
        }

        $domains = null;
        $moreDomains = false;
        if (Schema::hasTable('domains')) {
            $rows = Domain::where('customer_id', $customer->id)
                ->whereNotIn('status', Domain::DEAD_STATUSES)->latest('id')->limit(51)
                ->get(['domain', 'status', 'expires_at']);
            $moreDomains = $rows->count() > 50;
            $domains = $rows->take(50)->map(fn (Domain $domain) => [
                'name' => (string) $domain->domain,
                'status' => (string) $domain->status,
                'due_at' => $domain->expires_at?->toDateString(),
            ])->values();
        }

        // Explicit projection: no address, email, national ID, credentials,
        // payment details, supplier metadata, tokens or infrastructure IDs.
        return [
            'name' => $name === '' ? null : $name,
            'surname' => $surname === '' ? null : $surname,
            'hosting' => $services === null ? [] : $this->hosting($customer)->latest('id')
                ->get(['id', 'domain', 'name'])->map(fn (Service $service) => [
                    'id' => (int) $service->id, 'domain' => $service->domain, 'name' => $service->name,
                ])->values(),
            'balance_irt' => $balance,
            'available_irt' => $available,
            'services' => $services,
            'more_services' => $moreServices,
            'domains' => $domains,
            'more_domains' => $moreDomains,
            'tickets' => $this->ticketPage($customer, 1),
        ];
    }

    /** Never expose message bodies, staff notes, attachments or an admin link. */
    private function ticketPage(Customer $customer, int $page): ?array
    {
        try {
            $tickets = $customer->tickets()->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(6, ['subject', 'created_at'], 'page', $page);
            return [
                'total' => $tickets->total(), 'page' => $tickets->currentPage(),
                'has_more' => $tickets->hasMorePages(),
                'items' => $tickets->getCollection()->map(fn ($ticket) => [
                    'subject' => CardRedactor::mask((string) $ticket->subject),
                    'created_at' => $ticket->created_at?->toIso8601String(),
                ])->values(),
            ];
        } catch (\Throwable) {
            Log::warning('Reception ticket titles unavailable.');
            return null;
        }
    }

    public function tickets(Request $request, string $id, CustomerMatcher $matcher)
    {
        abort_unless($this->ready(), 503);
        $check = Validator::make($request->all(), ['page' => ['required', 'integer', 'min:1', 'max:10000']]);
        if ($check->fails()) return response()->json(['message' => 'شماره صفحه معتبر نیست.'], 422);
        $input = $check->validated();
        $call = $this->calls()->whereKey($id)->firstOrFail();
        [, $customer] = $this->matchCustomer($call, $matcher);
        abort_unless($customer, 404);
        return response()->json(['tickets' => $this->ticketPage($customer, (int) $input['page'])]);
    }

    private function searchText(?string $value): string
    {
        $map = array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), str_split('01234567890123456789'));
        $text = strtr(mb_strtolower((string) $value), $map + ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک']);
        return (string) preg_replace('/[\s\x{200C}\x{200D}\x{064B}-\x{065F}]+/u', '', $text);
    }

    public function summaries(Request $request, CustomerMatcher $matcher)
    {
        abort_unless($this->ready(), 503);
        $check = Validator::make($request->all(), [
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'from' => ['nullable', 'string', 'max:10'], 'to' => ['nullable', 'string', 'max:10'],
            'number' => ['nullable', 'string', 'max:24'], 'name' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:200'],
        ]);
        if ($check->fails()) return response()->json(['message' => 'مقادیر فیلترها را بررسی کنید.'], 422);
        $input = $check->validated();
        $calls = $this->calls();
        $days = [];
        foreach (['from', 'to'] as $field) {
            if (trim($input[$field] ?? '') === '') continue;
            $ymd = Jalali::parse($input[$field]);
            if (!$ymd || $ymd[0] < 1300 || $ymd[0] > 1600) {
                return response()->json(['message' => 'تاریخ شمسی معتبر وارد کنید.'], 422);
            }
            $days[$field] = Jalali::startOfDay($ymd[0], $ymd[1], $ymd[2], 'Asia/Tehran');
        }
        if (isset($days['from'], $days['to']) && $days['from']->gt($days['to'])) {
            return response()->json(['message' => 'تاریخ پایان باید بعد از تاریخ شروع یا برابر آن باشد.'], 422);
        }
        if (isset($days['from'])) $calls->where('started_at', '>=', $days['from']->utc());
        if (isset($days['to'])) $calls->where('started_at', '<', $days['to']->addDay()->utc());

        $nameFilter = $this->searchText($input['name'] ?? '');
        $textFilter = $this->searchText($input['summary'] ?? '');
        $digits = IranianPhone::digits($input['number'] ?? '');
        if (trim($input['number'] ?? '') !== '' && $digits === '') {
            return response()->json(['message' => 'شماره را با رقم وارد کنید.'], 422);
        }
        $page = (int) ($input['page'] ?? 1);
        $perPage = 15;
        $result = [];
        $count = 0;
        $contacts = [];
        // Search the encrypted notes only after call scoping. Do not copy plaintext
        // into a search index, URL, cache, or the response for an unrelated page.
        $query = $calls->select(['id', 'call_reference_id', 'caller_number', 'started_at'])
            ->whereIn('call_reference_id', ReceptionCallNote::select('call_reference_id'))
            ->addSelect([
                'desk_summary' => ReceptionCallNote::select('summary')->whereColumn('call_reference_id', 'phone_calls.call_reference_id'),
                'desk_name' => ReceptionCallNote::select('caller_name')->whereColumn('call_reference_id', 'phone_calls.call_reference_id'),
            ])->withCasts(['desk_summary' => 'encrypted', 'desk_name' => 'encrypted'])
            ->orderByDesc('started_at')->orderByDesc('id');
        foreach ($query->lazy(60) as $call) {
            $number = (string) $call->caller_number;
            if ($digits !== '') {
                $national = IranianPhone::normalize($number);
                if (!str_contains(IranianPhone::digits($number), $digits)
                    && (!$national || (!str_contains('0'.$national, $digits) && !str_contains('98'.$national, $digits)))) continue;
            }
            if ($textFilter !== '' && !str_contains($this->searchText($call->desk_summary), $textFilter)) continue;
            $onPage = $count >= ($page - 1) * $perPage && $count < $page * $perPage;
            if ($nameFilter === '' && !$onPage) {
                $count++;
                continue;
            }
            if (!isset($contacts[$number])) {
                [, $customer] = $this->matchCustomer($call, $matcher);
                $contacts[$number] = [$customer !== null, $customer ? $this->contactName($customer)[0] : ''];
            }
            [$matched, $registered] = $contacts[$number];
            $name = $registered !== '' ? $registered : (string) $call->desk_name;
            if ($nameFilter !== '' && !str_contains($this->searchText($name), $nameFilter)) continue;
            $count++;
            if ($onPage) {
                $result[] = [
                    'id' => (int) $call->id, 'started_at' => $call->started_at->toIso8601String(),
                    'number' => $number, 'name' => $name, 'matched' => $matched, 'summary' => $call->desk_summary,
                ];
            }
        }
        return response()->json([
            'items' => $result, 'total' => $count, 'page' => $page, 'has_more' => $count > $page * $perPage,
        ]);
    }

    private function noteData(ReceptionCallNote $note): array
    {
        return [
            'caller_name' => $note->caller_name,
            'summary' => $note->summary,
            'version' => $note->version,
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }

    public function note(Request $request, string $id)
    {
        abort_unless($this->ready(), 503);
        $data = $request->validate([
            'caller_name' => ['nullable', 'string', 'max:120'],
            'summary' => ['required', 'string', 'max:4000'],
            'version' => ['required', 'integer', 'min:0'],
        ]);

        return DB::transaction(function () use ($request, $data, $id) {
            $call = $this->calls()->whereKey($id)->lockForUpdate()->firstOrFail();
            $note = ReceptionCallNote::where('call_reference_id', $call->call_reference_id)->lockForUpdate()->first();
            if ((int) ($note?->version ?? 0) !== (int) $data['version']) {
                // Never overwrite another editor's note on a stale browser tab.
                return response()->json(['message' => 'یادداشت در نشست دیگری تغییر کرده است. ابتدا نسخه تازه را بررسی کنید.'], 409);
            }

            $note ??= new ReceptionCallNote(['call_reference_id' => $call->call_reference_id, 'version' => 0]);
            $name = trim((string) ($data['caller_name'] ?? ''));
            $note->fill([
                'caller_name' => $name === '' ? null : $name,
                'summary' => trim($data['summary']),
                'editor_user_id' => Auth::guard('web')->id(),
                'version' => (int) $note->version + 1,
            ]);
            $note->save();

            return response()->json(['note' => $this->noteData($note)]);
        });
    }
}
