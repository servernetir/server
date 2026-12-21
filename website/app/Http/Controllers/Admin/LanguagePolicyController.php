<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\VisitorLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LanguagePolicyController extends Controller
{
    private const LANGUAGES = [
        'fa' => 'فارسی', 'en' => 'انگلیسی', 'tr' => 'ترکی استانبولی', 'az' => 'آذربایجانی',
        'ru' => 'روسی', 'fr' => 'فرانسوی', 'ar' => 'عربی',
    ];

    public function edit(): Response
    {
        $settings = VisitorLanguage::settings();
        $form = [
            'enabled' => $settings['enabled'],
            'fallback' => $settings['fallback'],
            'exceptions' => implode("\n", array_keys($settings['exceptions'])),
        ];
        foreach (self::LANGUAGES as $code => $name) {
            $form['countries'][$code] = implode(' ', array_keys($settings['countries'], $code, true));
        }

        return $this->page($form);
    }

    public function update(Request $request): Response|RedirectResponse
    {
        $input = $request->only(['intent', 'enabled', 'fallback', 'countries', 'exceptions',
            'sample_ip', 'sample_country', 'preference']);
        $languages = array_keys(self::LANGUAGES);
        $simulate = ($input['intent'] ?? '') === 'simulate';

        try {
            $data = Validator::make($input, [
                'intent' => ['required', 'in:simulate,save'],
                'enabled' => ['required', 'boolean'],
                'fallback' => ['required', 'string', Rule::in(array_diff($languages, ['fa']))],
                'countries' => ['required', 'array:'.implode(',', $languages), 'required_array_keys:'.implode(',', $languages)],
                'countries.*' => ['nullable', 'string', 'max:1500'],
                'exceptions' => ['present', 'nullable', 'string', 'max:8192'],
                'sample_ip' => ['exclude_unless:intent,simulate', 'nullable', 'ip'],
                'sample_country' => ['exclude_unless:intent,simulate', 'nullable', 'string', 'size:2'],
                'preference' => ['exclude_unless:intent,simulate', 'nullable', 'string', Rule::in($languages)],
            ], [
                'fallback.*' => 'یک زبان پیش‌فرض به‌جز فارسی انتخاب کنید.',
                'countries.*' => 'فهرست کشورها کامل یا معتبر نیست.',
                'exceptions.*' => 'فهرست نشانی‌ها باید متن و حداکثر ۸۱۹۲ نویسه باشد.',
                'sample_ip.*' => 'نشانی نمونه باید یک IPv4 یا IPv6 معتبر باشد.',
                'sample_country.*' => 'کد دوحرفی کشور نمونه را وارد کنید.',
                'preference.*' => 'زبان انتخابی معتبر نیست.',
            ])->validate();

            $settings = [
                'enabled' => (bool) $data['enabled'],
                'fallback' => $data['fallback'],
                'countries' => $this->countries($data['countries']),
                'exceptions' => $this->exceptions($data['exceptions'] ?? ''),
            ];

            if ($simulate) {
                $country = strtoupper($data['sample_country'] ?? '');
                if ($country !== '' && ! $this->validCountry($country)) {
                    throw ValidationException::withMessages(['sample_country' => 'کد کشور نمونه معتبر نیست.']);
                }
                $preview = VisitorLanguage::resolve($data['sample_ip'] ?? '', $country ?: null, $data['preference'] ?? null, $settings);

                return $this->page($input, $preview);
            }
        } catch (ValidationException $e) {
            // Keep sensitive addresses out of flashed input, including on invalid submissions.
            return $this->page($input, null, $e->validator->errors()->first());
        }

        VisitorLanguage::save($settings);

        return redirect()->route('admin.languages')->with('ok', 'تنظیمات پیشنهاد زبان ذخیره شد.');
    }

    private function page(array $form, ?string $preview = null, ?string $problem = null): Response
    {
        return response()->view('admin.language-policy', [
            'languages' => self::LANGUAGES,
            'form' => $form,
            'preview' => $preview,
            'problem' => $problem,
        ], $problem === null ? 200 : 422)->header('Cache-Control', 'private, no-store');
    }

    private function validCountry(string $code): bool
    {
        return in_array($code, explode(' ', VisitorLanguage::COUNTRY_CODES), true);
    }

    private function countries(array $groups): array
    {
        $countries = [];
        foreach ($groups as $language => $codes) {
            foreach (preg_split('/[\s,،]+/u', strtoupper($codes ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $code) {
                if (! $this->validCountry($code)) {
                    throw ValidationException::withMessages(['countries' => 'کد کشور در بخش '.self::LANGUAGES[$language].' معتبر نیست.']);
                }
                if (isset($countries[$code])) {
                    throw ValidationException::withMessages(['countries' => "کد کشور $code تکراری است. به هر کشور فقط یک زبان اختصاص دهید."]);
                }
                if (($code === 'IR') !== ($language === 'fa')) {
                    throw ValidationException::withMessages(['countries' => 'فارسی فقط به ایران اختصاص دارد.']);
                }
                $countries[$code] = $language;
            }
        }
        if (($countries['IR'] ?? null) !== 'fa') {
            throw ValidationException::withMessages(['countries' => 'کد IR باید برای فارسی ثبت شود.']);
        }

        return $countries;
    }

    private function exceptions(string $lines): array
    {
        $rules = [];
        foreach (preg_split('/\R/u', $lines) as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            [$ip, $prefix] = array_pad(explode('/', trim($line), 2), 2, null);
            $number = $index + 1;
            if (! filter_var($ip, FILTER_VALIDATE_IP)) {
                throw ValidationException::withMessages(['exceptions' => "نشانی IP در سطر $number معتبر نیست."]);
            }

            $binary = inet_pton($ip);
            $bits = strlen($binary) * 8;
            $range = $bits === 32 ? 24 : 64;
            $key = inet_ntop($binary);
            if ($prefix !== null) {
                if (! ctype_digit($prefix) || (int) $prefix < $range || (int) $prefix > $bits) {
                    throw ValidationException::withMessages(['exceptions' => "طول پیشوند در سطر $number باید بین $range و $bits باشد."]);
                }
                // Refuse to silently widen a host address to a whole subnet.
                for ($i = (int) $prefix; $i < $bits; $i++) {
                    if (ord($binary[intdiv($i, 8)]) & (128 >> ($i % 8))) {
                        throw ValidationException::withMessages(['exceptions' => "در سطر $number آدرس ابتدای شبکه را وارد کنید."]);
                    }
                }
                if ((int) $prefix < $bits) {
                    $key .= '/'.(int) $prefix;
                }
            }
            if (isset($rules[$key])) {
                throw ValidationException::withMessages(['exceptions' => "نشانی سطر $number تکراری است."]);
            }
            $rules[$key] = 'fa';
        }

        return $rules;
    }
}
