<?php

namespace App\Services\Billing;

use App\Http\Controllers\Admin\ServiceController;
use App\Mail\TemplateMail;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Service;
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Only the two automatic issuers call this policy, under the existing service lock. */
final class AutomaticHostingRenewal
{
    private const GROUPS = [
        'wordpress', 'woocommerce', 'python', 'email', 'linux', 'windows',
        'reseller-linux', 'reseller-windows', 'reseller-wordpress', 'reseller-directadmin',
    ];

    private const NOTICE = 'hosting_renewal_notice';

    public function quote(Service $s): ?array
    {
        if ($s->isCloud() || filled($s->cloud_image_key) || $s->price <= 0
            || ! in_array($s->cycle, ['monthly', 'quarterly', 'semiannual', 'yearly'], true)
            || ! in_array($s->server?->type, ['whm', 'plesk', 'directadmin'], true)) {
            return null;
        }
        $renew = app(ServiceRenewals::class);
        if (! $renew->eligible($s) || ! ($p = $renew->product($s))
            || ! in_array($p->group, self::GROUPS, true) || app(HostingUpgrades::class)->open($s)) {
            return null;
        }
        // Same SKU, location, currency, rounding, period discount and tax as the customer preview.
        $q = $renew->options($s)[$s->cycle] ?? null;
        if (! $q || $q['basis'] !== 'catalog' || $q['product_id'] !== (int) $p->id || $q['price'] <= 0) {
            ErrorTracker::noteOnce('pricing', 'تعرفه معتبر تمدید هاست در دسترس نبود. مبلغ قرارداد حفظ شد.', 3600, ['service' => $s->id]);

            return null;
        }
        // Never introduce a surprise increase if the first invoice is late or no email can be addressed.
        if ($q['total'] > $s->total() && ($s->next_due_at->toDateString() <= now(RenewalTerms::timezone())->toDateString()
            || ! filter_var($s->customer?->email, FILTER_VALIDATE_EMAIL))) {
            ErrorTracker::noteOnce('billing', 'امکان اطلاع قبلی افزایش تمدید هاست نبود. مبلغ این دوره حفظ شد.', 3600, ['service' => $s->id]);

            return null;
        }

        return $q;
    }

    public function issueLocked(Service $s): Invoice
    {
        $q = $this->quote($s);
        $issuer = app(ServiceController::class);
        $old = $s->total();
        if (! $q || ($q['price'] === (int) $s->price && $q['tax_percent'] === (int) $s->tax_percent)) {
            return $issuer->issueInvoice($s);
        }
        // Align the future billing terms exactly as a manual period selection would.
        // No payment, balance movement, change to a due date or old invoice.
        $s->forceFill(['price' => $q['price'], 'tax_percent' => $q['tax_percent']])->save();
        $invoice = $issuer->issueInvoice($s);
        if ($invoice->subtotal !== $q['price'] || $invoice->total !== $q['total']) {
            throw new \LogicException('Automatic hosting renewal quote changed during issue');
        }
        if ($old === $q['total']) {
            return $invoice;
        }
        $locale = in_array($s->customer?->locale, ['fa', 'en', 'tr', 'az', 'ar', 'ru', 'fr'], true)
            ? $s->customer->locale : 'fa';
        $date = $s->next_due_at->toDateString();
        $fmt = static fn ($value) => $locale === 'fa' ? fa_num(number_format($value)) : number_format($value);
        $params = ['old' => $fmt($old), 'new' => $fmt($q['total']), 'months' => $fmt(Service::monthsIn($s->cycle)),
            'date' => $locale === 'fa' ? fa_num(sdate($s->next_due_at)) : $date];
        $line = trans('hosting-renewal.change', $params, $locale);
        $item = $invoice->items()->sole();
        $item->forceFill(['description' => trim($item->description."\n".$line)])->save();
        ActivityLog::forService($s, 'renew', $line, 'system');

        if ($q['total'] > $old) {
            $meta = (array) $s->provision_meta;
            $meta[self::NOTICE] = [
                'status' => 'queued', 'invoice' => $invoice->id, 'due' => $date, 'cycle' => $s->cycle,
                'total' => $q['total'], 'locale' => $locale, 'text' => $line, 'customer' => $s->customer_id,
            ];
            $s->forceFill(['provision_meta' => $meta])->save();
            DB::afterCommit(fn () => $this->deliver($s->id, $invoice->id));
        }

        return $invoice;
    }

    /** Recover a lost post-commit callback. Never replay a possibly accepted SMTP transfer. */
    public function recover(): void
    {
        Service::where('provision_meta->hosting_renewal_notice->status', 'queued')
            ->select(['id', 'provision_meta'])->chunkById(50, function ($batch) {
                foreach ($batch as $s) {
                    $this->deliver($s->id, (int) $s->provision_meta[self::NOTICE]['invoice']);
                }
            });
        if (Service::where('provision_meta->hosting_renewal_notice->status', 'sending')
            ->where('provision_meta->hosting_renewal_notice->claimed', '<', now()->subMinutes(30)->timestamp)->exists()) {
            ErrorTracker::noteOnce('notify', 'وضعیت ارسال اعلان افزایش قیمت هاست نیازمند تطبیق است.', 3600);
        }
    }

    private function deliver(int $id, int $invoiceId): void
    {
        try {
            $payload = DB::transaction(function () use ($id, $invoiceId) {
                $s = Service::whereKey($id)->lockForUpdate()->first();
                $meta = (array) $s?->provision_meta;
                $n = $meta[self::NOTICE] ?? [];
                if (($n['status'] ?? '') !== 'queued' || $n['invoice'] !== $invoiceId) {
                    return null;
                }
                $invoice = $s->invoices()->whereKey($invoiceId)->where('customer_id', $n['customer'])
                    ->where('kind', 'service')->where('total', $n['total'])->outstanding()->first();
                $valid = $invoice && (int) $s->customer_id === (int) $n['customer']
                    && $s->cycle === $n['cycle'] && $s->next_due_at?->toDateString() === $n['due']
                    && in_array($s->status, ['active', 'suspended'], true)
                    && $n['due'] > now(RenewalTerms::timezone())->toDateString();
                $meta[self::NOTICE]['status'] = $valid ? 'sending' : 'obsolete';
                $meta[self::NOTICE]['claimed'] = now()->timestamp;
                $s->forceFill(['provision_meta' => $meta])->save();

                return $valid ? [$s, $invoice, $n] : null;
            });
            if (! $payload) {
                return;
            }
            [$s, $invoice, $n] = $payload;
            $locale = $n['locale'];
            $subject = trans('hosting-renewal.increase', [], $locale);
            $previous = app()->getLocale();
            try {
                app()->setLocale(in_array($locale, ['fa', 'en', 'tr'], true) ? $locale : 'en');
                $url = console_lroute('account.invoice', $invoice);
            } finally {
                app()->setLocale($previous);
            }
            $body = e($s->name).'<br>'.e($n['text']).'<br><a href="'.e($url).'">'
                .e(trans('hosting-renewal.invoice', [], $locale)).' '.e($invoice->number).'</a>';
            $sent = Mail::mailer('smtp')->to($s->customer->email)->send(new TemplateMail($subject, $body, $locale));
            $status = $sent === null ? 'unconfirmed' : 'accepted';
        } catch (\Throwable) {
            $status = 'unconfirmed';
        }
        try {
            DB::transaction(function () use ($id, $invoiceId, $status) {
                $s = Service::whereKey($id)->lockForUpdate()->first();
                $meta = (array) $s?->provision_meta;
                if (($meta[self::NOTICE]['invoice'] ?? null) === $invoiceId && $meta[self::NOTICE]['status'] === 'sending') {
                    $meta[self::NOTICE]['status'] = $status;
                    $s->forceFill(['provision_meta' => $meta])->save();
                }
            });
        } catch (\Throwable) {
            $status = 'unconfirmed';
        }
        if ($status !== 'accepted') {
            ErrorTracker::noteOnce('notify', 'پذیرش ایمیل افزایش قیمت تمدید هاست تأیید نشد. اعلان در فاکتور ثبت شده است.',
                1800, ['service' => $id, 'invoice' => $invoiceId]);
        }
    }
}
