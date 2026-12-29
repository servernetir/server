<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CloudImage;
use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\TunnelAgent;
use App\Models\TunnelJob;
use App\Services\Cloud\ArvanReinstall;
use App\Services\Cloud\CloudManager;
use App\Services\Cloud\CloudOperations;
use App\Services\Cloud\HourlyCycleConverter;
use App\Services\Cloud\HourlyGpuStart;
use App\Services\Cloud\GpuWorkspace;
use App\Services\Cloud\InterruptibleBillingClock;
use App\Services\Customer\PersianCloudSales;
use App\Services\Finance\Wallet;
use App\Support\ExitCountries;
use App\Support\TunnelProfile;
use App\Support\WireGuardKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * مدیریتِ سرورِ ابری در پنلِ مشتری.
 *
 * ⚠️ سه قاعدهٔ امنیتیِ این کنترلر:
 *
 * ۱) **مالکیت در هر متد.** `abort_unless($service->customer_id === …, 404)` —
 *    ۴۰۴ نه ۴۰۳، تا وجود/نبودِ سرویسِ دیگران هم لو نرود.
 *
 * ۲) **عملیاتِ پاک‌کنندهٔ داده تأییدِ صریح می‌خواهد.** نصبِ دوبارهٔ سیستم‌عامل
 *    کلِ دیسک را پاک می‌کند؛ فرم باید `confirm=DELETE` بفرستد. یک کلیکِ اشتباه
 *    نباید دادهٔ مشتری را ببرد.
 *
 * ۳) **محدودیتِ نرخ روی هر عمل.** کسی نباید بتواند با نگه‌داشتنِ کلیدِ Enter صد
 *    درخواستِ ریبوت به زیرساخت بفرستد (هم سرورش را می‌کشد، هم سهمیهٔ API ما).
 *
 * ⚠️ قاعدهٔ سفیدبرچسبی: هیچ پیامی در این کنترلر نامِ زیرساخت را نمی‌گوید. اگر
 * قابلیتی پشتیبانی نشود، پیامِ خنثای «برای این سرور در دسترس نیست» می‌آید.
 */
class CloudServerController extends Controller
{
    public function __construct(
        private CloudManager $manager,
        private CloudOperations $ops,
        private InterruptibleBillingClock $billingClock,
    ) {}

    private function ownedService(Service $service): Service
    {
        $customer = request()->attributes->get('api_customer') ?? Auth::guard('customer')->user();
        abort_unless($customer && $service->customer_id === $customer->id, 404);

        return $service;
    }

    /**
     * گیتِ عملیاتِ **نوشتنی** — سرویسِ تعلیق‌شده نباید دستکاری شود.
     *
     * 🔴 چرا حیاتی است: «تعلیقِ سرورِ ابری» یعنی **خاموش کردن** (نه بستنِ
     * دسترسی مثلِ cPanel). بی‌این گیت، مشتریِ بدهکاری که سرورش به‌خاطر
     * پرداخت‌نشدن خاموش شده، فقط با زدنِ دکمهٔ «روشن کردن» تعلیق را خودش لغو
     * می‌کند و تا ابد سرورِ ما را می‌چرخانَد؛ یعنی کلِ سازوکارِ تعلیق بی‌اثر
     * می‌شود و اجارهٔ سرور را ما می‌دهیم.
     *
     * خواندن (show/status/metrics) باز می‌ماند تا مشتری بتواند وضعیت و فاکتورِ
     * بازش را ببیند — بستنِ آن فقط سردرگمی می‌سازد.
     */
    private function denyIfNotWritable(Service $service): ?RedirectResponse
    {
        if (\App\Services\Cloud\ManagedCommunityCatalog::handles($service)
            && ($service->status !== 'active' || $service->provision_status !== 'done')) {
            return back()->withErrors(__('ui.cx_not_ready'));
        }
        if (in_array($service->status, ['suspended', 'cancelled', 'expired', 'terminated', 'pending'], true)) {
            return back()->withErrors(
                __('panel.cloud_suspended')
            );
        }

        return null;
    }

    /**
     * پیامِ خطای زیرساخت را پیش از نمایش به مشتری پاک‌سازی کن.
     *
     * ⚠️ پیامِ خامِ ارائه‌دهنده معمولاً شناسه‌های بومی دارد؛ مثلاً
     * «Server 55443322 (cx22 in fsn1) is locked» — یعنی شناسهٔ سرور، نامِ بومیِ
     * پلن و کدِ دیتاسنتر، هر سه در صفحهٔ مشتری. همین سه ستون در `$hidden` مدل‌ها
     * پنهان شده‌اند، پس چاپشان در پیامِ خطا همان قاعده را از درِ پشتی می‌شکند.
     * متنِ خام فقط در `last_error` و لاگ می‌مانَد که مدیر می‌بیند.
     */
    private function safeMessage(string $raw, ?CloudInstance $instance): string
    {
        return \App\Support\PanelText::text($this->ops->scrub($raw, $instance));
    }

    private function instanceOf(Service $service): ?CloudInstance
    {
        return CloudInstance::where('service_id', $service->id)->first();
    }

    private function powerActions(?CloudInstance $instance): array
    {
        return app(\App\Services\Cloud\CloudPower::class)->actions($instance);
    }

    /** Explicit, owner-only, repeatable reveal; ordinary GET never decrypts this secret. */
    public function n8nAccess(Request $request, Service $service): RedirectResponse|JsonResponse
    {
        $this->ownedService($service);
        abort_unless(\App\Services\Cloud\ManagedN8nCatalog::handles($service) && ! $service->isDead(), 404);
        $instance = $this->instanceOf($service);

        abort_unless($instance && data_get($instance->meta, 'n8n.state') === 'ready', 404);
        $secret = data_get($instance->meta, 'n8n.password_enc');
        abort_unless(is_string($secret) && $secret !== '', 404);
        $password = \Illuminate\Support\Facades\Crypt::decryptString($secret);
        ActivityLog::forService($service, 'access', 'Initial n8n password revealed by its owner.', 'customer');
        if ($request->expectsJson()) {
            return response()->json(['password' => $password])
                ->withHeaders(['Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache']);
        }
        return redirect(lroute('account.cloud.show', $service))
            ->with('revealed_n8n_'.$instance->id, $password)
            ->withHeaders(['Cache-Control' => 'no-store, private']);
    }

    public function communityAccess(Service $service): \Illuminate\Http\Response
    {
        $this->ownedService($service);
        abort_unless(\App\Services\Cloud\ManagedCommunityCatalog::handles($service)
            && $service->status === 'active' && $service->provision_status === 'done', 404);
        $instance = $this->instanceOf($service);
        abort_unless($instance && data_get($instance->meta, 'community.state') === 'ready'
            && $instance->webUrl(), 404);
        $encrypted = data_get($instance->meta, 'community.password_enc');
        abort_unless(is_string($encrypted) && $encrypted !== '', 404);
        ActivityLog::forService($service, 'access', 'Community owner viewed the initial administrator password.', 'customer');
        return response()->view('account.community-access', AccountController::shell('servers') + [
            'service' => $service, 'instance' => $instance,
            'initialPassword' => \Illuminate\Support\Facades\Crypt::decryptString($encrypted),
        ])->withHeaders(['Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache', 'Referrer-Policy' => 'no-referrer']);
    }

    // ───────────────────────── نمایش ─────────────────────────

    public function show(Service $service): \Illuminate\Http\Response
    {
        $this->ownedService($service);

        $instance = $this->instanceOf($service);
        $caps = $instance ? $this->manager->capabilitiesFor($instance) : [];
        $maintenance = [];
        if ($instance?->provider === 'arvan') {
            $maintenance = app(ArvanReinstall::class)->panel($service, $instance);
            $caps['console'] = $maintenance['reinstallState'] !== 'pending'
                && app(\App\Services\Cloud\ArvanConsoleBroker::class)->enabledFor($service);
            $caps['rescue'] = $maintenance['canRescue'];
            $caps['metrics'] = ($caps['metrics'] ?? false) && PersianCloudSales::allows();
            $caps['rebuild'] = ! empty($maintenance['keys']);
            $caps['reset_password'] = ($caps['reset_password'] ?? false)
                && $maintenance['canReset'];
        }
        if ($instance?->provider === 'vpstc') {
            $caps['console'] = app(\App\Services\Cloud\VpsTcConsoleBroker::class)->enabledFor($service);
        }
        if ($instance?->provider === 'proxmox') {
            $caps['console'] = app(\App\Services\Cloud\ProxmoxConsoleBroker::class)->enabledFor($service);
        }

        // آروان برای ایمیج‌های ویندوز API تغییر رمز ندارد (پاسخ زندهٔ API:
        // «Changing password ... is not possible»). قابلیتِ عمومیِ ارائه‌دهنده
        // برای لینوکس درست است، اما نمایشِ همان دکمه روی ویندوز مشتری را به
        // عملی می‌فرستاد که همیشه شکست می‌خورد.
        if ($instance?->provider === 'arvan' && $instance->isWindows()) {
            $caps['reset_password'] = false;
        }
        // The internal clone rebuild does not yet preserve purchased hardware.
        if ($instance?->provider === 'proxmox') {
            $caps['rebuild'] = false;
        }

        if (\App\Services\Cloud\ManagedN8nCatalog::handles($service)) {
            $caps['rebuild'] = false;
        }

        // Explicit POST reveals are repeatable. GET never decrypts credentials.
        // Scope the transient value to this instance and consume it on display.
        $password = $instance ? session()->pull('revealed_root_password_'.$instance->id) : null;
        $canReveal = $instance && $instance->hasPassword();
        if ($instance?->provider === 'arvan') {
            $canReveal = $canReveal && $service->status === 'active' && ! $service->hourlyBillingHeld()
                && ! $maintenance['inRescue'] && ! ArvanReinstall::busy($instance);
            $generation = session()->pull('revealed_generation_'.$instance->id);
            if (! $canReveal || $generation !== ArvanReinstall::consoleGeneration($instance)) { $password = null; }
        }
        if (\App\Services\Cloud\ManagedCommunityCatalog::handles($service)
            && ($service->status !== 'active' || ! $instance?->isDelivered())) {
            $password = null; $canReveal = false;
            $caps['reset_password'] = false;
        }
        if ($instance?->provider === 'lightnode'
            && (! $instance->ready_notified_at || ! in_array($instance->status, ['running', 'off'], true))) {
            $password = null; $canReveal = false;
        }

        // فازِ A: سوییچِ کشورِ خروج — فقط برای سرورهای میزبانِ ایران (Proxmox) که
        // تحویل شده‌اند. نامِ زیرساخت هیچ‌جا بیرون نمی‌رود (قاعدهٔ سفیدبرچسبی).
        $exitCapable = $this->exitAllowed($instance);

        // اکانت‌های تونلِ TCP — فقط اگر برای این سرور پروفایل تعریف شده باشد.
        $tunnel = TunnelProfile::fromInstance($instance);
        $rebuildKeys = $maintenance['keys'] ?? array_column($instance ? $this->ops->rebuildableImages($service)['images'] : [], 'key');

        // پوستهٔ پنل (منو، هویتِ کاربر) از همان منبعِ بقیهٔ صفحات می‌آید؛ بی‌آن،
        // layout به متغیرِ نبود می‌خورد و کلِ صفحه ۵۰۰ می‌شود.
        return response()->view('account.cloud-server', AccountController::shell(\App\Services\Cloud\ManagedN8nCatalog::handles($service) ? 'other' : 'servers') + [
            'service' => $service,
            'instance' => $instance,
            'caps' => $caps,
            'reinstallToken' => $maintenance['reinstallToken'] ?? null,
            'reinstallState' => $maintenance['reinstallState'] ?? null,
            'inRescue' => $maintenance['inRescue'] ?? false,
            'powerActions' => $this->powerActions($instance),
            'password' => $password,
            'canReveal' => $canReveal,
            'osList' => $instance ? CloudImage::catalog('os', $instance->provider)->whereIn('key', $rebuildKeys)->values() : collect(),
            'appList' => $instance ? CloudImage::catalog('app', $instance->provider)->whereIn('key', $rebuildKeys)->values() : collect(),
            // فازِ A
            'exitCapable' => $exitCapable,
            'exitOptions' => $exitCapable ? \App\Support\ExitEntitlement::options($instance, app()->getLocale()) : [],
            'exitCurrent' => $exitCapable ? ($instance->exitCountryCode() ?: ExitCountries::NONE) : null,
            // اکانت‌های تونلِ TCP
            'tunnel' => $tunnel,
            'tunnelPeers' => $tunnel?->peers() ?? [],
            'tunnelNextIp' => $tunnel?->nextIp(),
            'tunnelNextName' => $tunnel?->suggestedName() ?? '',
            'tunnelIssued' => session('tunnel_issued'),
            // ایجنتِ روتر: نصب‌شده؟ زنده؟ چند کار در صف؟
            // ⚠️ «نصب‌شده» و «زنده» عمداً دو چیزند — ایجنتی که سه روز است
            //    خبری ازش نیست از نظرِ مشتری کار نمی‌کند، و اگر یک برچسب
            //    نشانشان دهیم تا اولین اکانتِ ساخته‌نشده کسی خبردار نمی‌شود.
            'tunnelAgent' => $tunnel === null ? null : TunnelAgent::where('service_id', $service->id)->first(),
            'tunnelPending' => $tunnel === null ? 0 : TunnelJob::query()->forService((int) $service->id)->pending()->count(),
            // نام → وضعیتِ تحویل، فقط برای اکانت‌هایی که کارِ بازی دارند.
            'tunnelStates' => $tunnel === null ? [] : TunnelJob::query()
                ->forService((int) $service->id)
                ->where('status', '!=', 'done')
                ->orderBy('id')
                ->pluck('status', 'name')
                ->map(fn (string $st): string => $st === 'pending' ? 'pending' : 'failed')
                ->mapWithKeys(fn (string $st, string $n): array => [mb_strtolower($n) => $st])
                ->all(),
            // پرداختِ ساعتی: تبدیل به دوره‌ای + «وقتی اعتبار تمام شد»
            'cycleConvert' => $this->cycleConvertView($service),
            'creditOut' => $service->billing_mode === 'hourly' && ! $service->isDead()
                ? ((string) $service->on_credit_out ?: 'suspend') : null,
            'gpuIdle' => \App\Services\Cloud\GpuIdleRetention::presentation($service, $instance),
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * دادهٔ بخشِ «تبدیل به پرداختِ دوره‌ای» — `null` یعنی بخش نشان داده نشود.
     *
     * ⚠️ فقط وقتی همه‌چیز آماده است (`blocker() === null`). دکمه‌ای که روی زیرساختِ
     *    سنجیده‌نشده یا سرورِ تحویل‌نشده نشان داده شود و بعد خطا بدهد، همان تیکتی را
     *    می‌سازد که این قابلیت برای حذفش ساخته شد.
     */
    private function cycleConvertView(Service $service): ?array
    {
        $converter = app(HourlyCycleConverter::class);

        if ($service->billing_mode !== 'hourly' || $converter->blocker($service) !== null) {
            return null;
        }

        $quotes = $converter->quotes($service);

        if ($quotes === []) {
            return null;
        }

        $pending = $converter->pending($service);
        $invoice = $pending !== null ? Invoice::find($pending['invoice_id'] ?? 0) : null;

        return [
            'quotes' => $quotes,
            'spendable' => $converter->spendable($service),
            'pending' => $invoice !== null && in_array($invoice->status, ['unpaid', 'partial'], true) ? $pending : null,
            'pendingInvoice' => $invoice,
        ];
    }

    /**
     * مشتری سرورِ ساعتی را خودش دوره‌ای می‌کند (TK-261018-5379).
     *
     * کیف کافی ⇒ همین حالا؛ وگرنه فاکتورِ افزایشِ اعتبار و تبدیل پس از پرداخت.
     * منطقِ کامل و دلیلِ هر تصمیم در `HourlyCycleConverter`.
     */
    public function convertCycle(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($resp = $this->denyIfNotWritable($service)) {
            return $resp;
        }

        $key = 'cloud-cycle:'.$service->id;

        if (RateLimiter::tooManyAttempts($key, 6)) {
            return back()->withErrors(__('panel.cycle_convert_throttle'));
        }

        RateLimiter::hit($key, 60);

        $cycle = (string) $request->input('cycle');
        $r = app(HourlyCycleConverter::class)->request($service, $cycle);

        if ($r['status'] === 'converted') {
            // لاگِ فعالیت را خودِ `convert()` می‌نویسد — یک رخداد، یک ردیف
            return back()->with('ok', __('panel.cycle_convert_done', ['cycle' => Service::labelFor($cycle)]));
        }

        if ($r['status'] === 'invoice') {
            return redirect()->to(lroute('account.invoice', $r['invoice']))
                ->with('ok', __('panel.cycle_convert_invoice', ['hours' => fa_num((string) HourlyCycleConverter::QUOTE_TTL_HOURS)]));
        }

        return back()->withErrors(__(match ($r['reason'] ?? '') {
            'not_active' => 'panel.cycle_convert_e_not_active',
            'no_price' => 'panel.cycle_convert_e_no_price',
            default => 'panel.cycle_convert_e_unavailable',
        }));
    }

    /** «وقتی اعتبار تمام شد» — تا امروز فقط لحظهٔ خرید انتخاب‌شدنی بود */
    public function setCreditOut(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        $mode = (string) $request->input('on_credit_out');

        if ($service->billing_mode !== 'hourly' || $service->isDead()
            || ! in_array($mode, ['suspend', 'convert', 'terminate'], true)) {
            return back()->withErrors(__('panel.credit_out_na'));
        }

        if ((bool) $service->cloudPlan?->is_interruptible) {
            $mode = 'suspend';
        }
        $service->forceFill(['on_credit_out' => $mode])->save();

        ActivityLog::forService($service, 'settings',
            __('panel.credit_out_log', ['mode' => __('ui.cvb_hourly_end_'.$mode)]), 'customer', $request);

        return back()->with('ok', __('panel.credit_out_saved'));
    }

    /**
     * سوییچِ کشورِ خروج توسطِ خودِ مشتری (فازِ A).
     *
     * فقط «حالتِ مطلوب» را در `meta['exit_country']` می‌نویسد؛ اعمالِ واقعی با
     * ایجنتِ ایران در پیمایشِ بعدی است. مثلِ بقیهٔ کنش‌ها: مالکیت + گیتِ
     * نوشتنی + محدودیتِ نرخ. پیام‌ها نامِ زیرساخت را نمی‌گویند.
     */
    private function exitAllowed(?CloudInstance $instance): bool
    {
        return \App\Support\ExitEntitlement::allows($instance);
    }

    public function setExitCountry(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($resp = $this->denyIfNotWritable($service)) {
            return $resp;
        }

        $instance = $this->instanceOf($service);

        if (! $this->exitAllowed($instance)) {
            return back()->withErrors(__('ui.cx_egress_na'));
        }

        // محدودیتِ نرخ — مثلِ الگوی throttleِ بقیهٔ عملیاتِ این کنترلر
        $key = 'cloud-exit:'.$service->id;

        if (RateLimiter::tooManyAttempts($key, 6)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors(__('ui.cx_throttle', ['sec' => fa_num($seconds)]));
        }

        RateLimiter::hit($key, 60);

        $cc = strtolower(trim((string) $request->input('country')));

        $disable = ExitCountries::isNone($cc);

        // Re-read under the same locks used by the administrator toggle:
        // a concurrent revoke must not be overwritten by a stale guest request.
        $result = DB::transaction(function () use ($service, $cc, $disable) {
            $fresh = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $i = CloudInstance::where('service_id', $fresh->id)->lockForUpdate()->first();
            if ((int) $fresh->customer_id !== (int) $service->customer_id
                || $fresh->status !== 'active' || ! $this->exitAllowed($i)
                || CloudInstance::where('provider', 'proxmox')->where('provider_ref', $i->provider_ref)->count() !== 1) {
                return 'unavailable';
            }
            if (! \App\Support\ExitEntitlement::accepts($i, $cc)) {
                return 'country';
            }
            $meta = $i->meta ?? [];
            $meta['exit_country'] = $disable ? ExitCountries::NONE : $cc;
            $meta['exit_country_at'] = now()->toIso8601String();
            $meta['exit_country_by'] = 'customer';
            $i->forceFill(['meta' => $meta])->save();
            return 'saved';
        });
        if ($result !== 'saved') {
            return back()->withErrors(__($result === 'country' ? 'ui.cx_country_na' : 'ui.cx_egress_na'));
        }

        $label = $disable ? __('panel.exit_local') : mb_strtoupper($cc);

        $this->log($service, __('ui.act_cloud_exit', ['label' => $label]));

        return back()->with('ok', __('ui.cx_egress_set', ['label' => $label]));
    }

    /**
     * وضعیتِ زندهٔ سرور (AJAX) — برای نشانگرِ روشن/خاموش بی‌بارگذاریِ صفحه.
     *
     * خطای زیرساخت این‌جا هم ۲۰۰ برمی‌گردد با `ok=false`، چون یک نشانگرِ
     * ناموفق نباید کنسولِ مرورگر را پر از خطای ۵۰۰ کند.
     */
    public function status(Service $service): JsonResponse
    {
        $this->ownedService($service);
        if (($service->provision_status === \App\Services\Cloud\GpuCapacityOrders::WAIT
                || ($service->status === 'pending' && data_get($service->provision_meta, 'gpu_capacity_order.state') === 'awaiting_payment'))
            && \App\Services\Cloud\GpuCapacityOrders::managed($service) && ! $service->isDead()) {
            $state = \App\Services\Cloud\GpuCapacityOrders::displayState($service);
            return response()->json(['ok' => true, 'status' => 'building', 'ready' => false,
                'stage' => 'allocating', 'stage_index' => 2, 'waiting_capacity' => true,
                'label' => __('ui.gpu_order_'.$state), 'color' => 'var(--dim)',
                'capacity_state' => $state, 'checked_at' => data_get($service->provision_meta, 'gpu_capacity_order.checked_at')]);
        }
        if (in_array($service->status, Service::DEAD_STATUSES, true)) {
            return response()->json([
                'ok' => true, 'status' => $service->status, 'ready' => false,
                'closed' => true, 'stage' => 'closed', 'stage_index' => null,
                'label' => __('ui.cs_closed_h'), 'color' => 'var(--dim)',
            ]);
        }
        $instance = $this->instanceOf($service);

        if (\App\Services\Cloud\RobotGpuSales::handles($service) && $service->provision_status !== 'done') {
            return response()->json(['ok' => true, 'status' => 'building', 'ready' => false,
                'stage' => 'allocating', 'stage_index' => 2, 'label' => __('dedicated_gpu.delivery_wait'), 'color' => 'var(--dim)']);
        }

        // A definitive delivery failure is a terminal presentation state, not
        // another build step. Return safe codes only; keep raw errors internal.
        $orderIssue = \App\Services\Cloud\CloudOrderIssue::kind($service, $instance);
        if ($orderIssue === 'suspended') {
            return $this->suspendedStatus();
        }
        if ($orderIssue !== null) {
            return response()->json([
                'ok' => true, 'status' => 'delivery_failed', 'ready' => false,
                'delivery_issue' => $orderIssue, 'stage' => 'delivery_failed',
                'stage_index' => null, 'label' => __('cloud-order.'.$orderIssue.'.label'),
                'color' => 'var(--warn)',
            ]);
        }

        // ⚠️ هنوز شناسهٔ سرور نداریم (سفارشِ دومرحله‌ای تازه ثبت شده). صفحه باید
        // «سفارش ثبت شد» ببیند، نه «نامشخص» — و مطلقاً نه «آماده».
        if ($instance === null || blank($instance->provider_ref)) {
            return response()->json([
                'ok' => false, 'status' => 'building', 'ready' => false,
                'stage' => $instance?->stage() ?? 'ordered',
                'stage_index' => $instance?->stageIndex() ?? 0,
            ]);
        }

        if ($instance->provider === 'arvan' && ArvanReinstall::state($instance) === 'pending') {
            app(ArvanReinstall::class)->poll($service, $instance);
            $this->ownedService($service->refresh());
            $instance->refresh();
            abort_unless($instance->service_id === $service->id, 404);
            if (ArvanReinstall::state($instance) === 'pending') {
                return response()->json(['ok' => true, 'status' => 'building', 'ready' => false,
                    'stage' => 'building', 'stage_index' => 1, 'reinstall_state' => 'pending',
                    'label' => __('ui.cs_stage_building'), 'color' => 'var(--dim)'])
                    ->header('Cache-Control', 'no-store, private');
            }
        }
        $driver = $this->manager->forInstance($instance);

        if ($driver === null) {
            return response()->json($this->statePayload($instance, false));
        }

        // ⚠️ کش لازم است، نه تجملی: این متد را صفحه هر ۳۰ ثانیه می‌پرسد و هر
        // تماس یک درخواستِ واقعی روی **توکنِ مشترکِ کلِ پروژه** است. سهمیهٔ
        // ساعتیِ زیرساخت مشترک است، پس یک تبِ رهاشده (یا یک حلقهٔ ساده با
        // کوکیِ نشست) می‌تواند سهمیه را بسوزاند و از آن لحظه **تحویلِ سرورِ
        // همهٔ مشتریانِ دیگر** شکست بخورد. ۲۰ ثانیه برای نشانگرِ روشن/خاموش
        // کافی است و بار را ~۹۰٪ کم می‌کند.
        $freshRead = false;
        $r = Cache::remember(
            'cloud-st:'.$instance->id,
            now()->addSeconds(20),
            function () use ($driver, $instance, &$freshRead): array {
                $freshRead = true;
                $observedAt = now()->toISOString();

                $snapshot = $driver->serverStatus((string) $instance->provider_ref);
                $snapshot['_observed_at'] = $observedAt;

                return $snapshot;
            }
        );

        if ($instance->provider === 'aeza') {
            // Observe once per live GET. A cached reply must never undo a later
            // suspension, reapply an old one or refer to a replacement server.
            $review = $freshRead ? app(\App\Services\Cloud\AezaLifecycleReview::class)->observe($instance, $r) : null;
            if (! $freshRead || $review !== null) {
                $current = $this->instanceOf($service->refresh());
                if (\App\Services\Cloud\CloudOrderIssue::kind($service, $current) === 'suspended') {
                    return $this->suspendedStatus();
                }
                if (! $current || $current->getKey() !== $instance->getKey()
                    || $current->provider_ref !== $instance->provider_ref
                    || ($review['reason'] ?? null) === 'identity_unverified') {
                    return response()->json(['ok' => false, 'status' => 'unknown', 'ready' => false]);
                }

                return response()->json($this->statePayload($current, (bool) $r['ok']));
            }
        }

        if ($r['ok']) {
            // Reconciliation may have persisted verified access and the
            // supplier renewal anchor after this instance was loaded.
            if ($instance->provider === 'vpstc') { $instance->refresh(); }
            $this->billingClock->record($service, $instance, (string) $r['status'], [
                'ipv4' => $r['ipv4'] ?: $instance->ipv4,
                'ipv6' => $r['ipv6'] ?: $instance->ipv6,
                'hostname' => filled($r['hostname'] ?? null) ? $r['hostname'] : $instance->hostname,
                'synced_at' => now(),
                ...($instance->provider === 'arvan' ? [] : ['meta' => array_merge($instance->meta ?? [], isset($r['build'])
                    ? ['gpu_build' => $r['build']] : [])]),
            ], observedAt: isset($r['_observed_at']) ? \Illuminate\Support\Carbon::parse($r['_observed_at']) : null);
        }

        return response()->json(
            $this->statePayload($instance->fresh(), (bool) $r['ok'], $r['gpu_idle_proof'] ?? null)
            /*
            | `build` فقط از درایورهایی می‌آید که ریزمرحلهٔ ساخت را می‌دانند
            | (فعلاً خطِ GPU: فازِ pulling با درصدِ **واقعی**، بعد وضعیتِ گره).
            | بقیهٔ درایورها کلید را ندارند ⇒ null ⇒ صفحه چیزی اضافه نشان
            | نمی‌دهد — همان قاعدهٔ «عددِ من‌درآوردی ممنوع».
            */
            + ['traffic' => $r['traffic_used_gb'] ?? null, 'build' => $r['build'] ?? null, 'observed_at' => $r['_observed_at'] ?? null]
            + ($instance->provider === 'salad' && $r['ok'] && $service->status === 'active'
                && ($r['status'] ?? null) === 'running' && is_array($r['gpu_usage'] ?? null)
                ? ['gpu_usage' => array_intersect_key($r['gpu_usage'], array_flip(['cpu', 'ram_mb', 'ram_percent']))] : [])
        );
    }

    private function suspendedStatus(): JsonResponse
    {
        return response()->json([
            'ok' => true, 'status' => 'suspended', 'ready' => false,
            'delivery_issue' => 'suspended', 'stage' => 'suspended', 'stage_index' => null,
            'label' => __('cloud-order.suspended.label'), 'color' => 'var(--warn)',
        ]);
    }

    /**
     * تنها شکلِ پاسخِ وضعیت — تا صفحه و کرون یک تعریف از «آماده» داشته باشند.
     *
     * 🔴 `ready` عمداً از `CloudInstance::isDelivered()` می‌آید و نه از رشتهٔ
     * وضعیت. باگِ گزارش‌شده همین بود: پنل «ساخته شد» می‌گفت در حالی که زیرساخت
     * `activating` می‌گفت. هر وضعیتِ ناشناخته (یا بی‌IP) ⇒ آماده **نیست**.
     *
     * @return array<string,mixed>
     */
    private function statePayload(CloudInstance $instance, bool $ok, ?array $idleProof = null): array
    {
        $payload = [
            'ok' => $ok,
            'status' => $instance->status,
            /*
            | برچسبِ نشانگر هم از همان تعریف می‌آید. تا پیش از تحویل، **مرحله**
            | را می‌گوید نه رشتهٔ خامِ زیرساخت — وگرنه مشتری روی سرورِ در حالِ
            | ساخت کلمهٔ «نامشخص» می‌دید، که هم بی‌معنی است هم نگران‌کننده.
            */
            'label' => ! $ok && $instance->isGpuApp() ? __('ui.cs_gpu_phase_checking') : ($instance->isDelivered()
                ? $instance->statusLabel()
                : __('ui.cs_stage_'.$instance->stage())),
            'color' => $instance->statusColor(),
            'ipv4' => $instance->isGpuApp() ? null : $instance->ipv4,
            'ready' => $instance->isDelivered(),
            'stage' => $instance->stage(),
            'stage_index' => $instance->stageIndex(),
        ];
        if ($instance->provider === 'arvan') {
            $payload['reinstall_state'] = ArvanReinstall::state($instance);
        }
        if (config('gpu_idle.enabled', false) && $instance->isGpuApp() && $instance->service) {
            $payload['gpu_idle'] = \App\Services\Cloud\GpuIdleRetention::presentation(
                $instance->service, $instance, $ok, $idleProof, true);
        }

        return $payload;
    }

    /** نمودارِ مصرف (AJAX) */
    public function metrics(Request $request, Service $service): JsonResponse
    {
        $this->ownedService($service);
        $instance = $this->instanceOf($service);

        if ($instance === null || blank($instance->provider_ref)) {
            return response()->json(['ok' => false, 'series' => []]);
        }

        if ($instance->provider === 'arvan' && (! PersianCloudSales::allows() || $service->isDead())) {
            return response()->json(['ok' => false, 'series' => []]);
        }
        $driver = $this->manager->forInstance($instance);
        $window = in_array($request->query('window'), ['1h', '24h', '7d', '30d'], true)
            ? (string) $request->query('window') : '24h';

        // نمودار گران‌ترین تماسِ این حوزه است (بازهٔ زمانی + گامِ نمونه‌برداری)
        // و دادهٔ ۲۴ ساعت با دو دقیقه تأخیر هیچ تفاوتی برای کاربر ندارد.
        $r = Cache::remember(
            'cloud-mx:'.$instance->id.':'.$window,
            now()->addMinutes(2),
            fn () => $driver?->metrics((string) $instance->provider_ref, $window)
                ?? ['ok' => false, 'series' => [], 'message' => '']
        );

        return response()->json(['ok' => (bool) $r['ok'], 'series' => $r['series'] ?? []]);
    }

    // ───────────────────────── عملیات ─────────────────────────

    /**
     * روشن/خاموش/راه‌اندازیِ دوباره.
     *
     * توجه: «خاموش» در درایور به `shutdown` نرم (ACPI) نگاشت می‌شود نه کشیدنِ
     * برق — روی سرورِ دیتابیس‌دار، قطعِ ناگهانی داده را خراب می‌کند.
     */
    /** Reveal the stored credential on explicit owner request, including repeat requests. */
    public function revealPassword(Request $request, Service $service): RedirectResponse|JsonResponse
    {
        $this->ownedService($service);

        $instance = $service->cloudInstance;
        $intent = $request->input('workspace');
        $notebook = GpuWorkspace::isNotebook($instance);
        if ($intent !== null || $notebook) {
            $origin = GpuWorkspace::origin($service, $instance);
            if ($intent !== null) {
                abort_unless($notebook && $request->expectsJson()
                    && in_array($intent, ['launch', 'open', 'password', 'api'], true), 404);
            }
            if (! $origin || ! ($gate = $instance->accessToken())) {
                return $intent !== null ? response()->json(['ok' => false], 409)
                    : back()->withErrors(__('ui.cx_not_ready'));
            }
            $headers = ['Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache', 'Referrer-Policy' => 'no-referrer'];
            // Only the existing gateway handshake uses a URL. Never put the notebook password in it.
            $launch = $origin.'/lab?sn_token='.$gate;
            if ($intent === 'open' || $intent === 'api') {
                $staff = $request->session()->has('impersonator_id');
                ActivityLog::forService($service, $staff ? 'impersonate' : 'access',
                    'Notebook gateway access requested.', $staff ? 'staff' : 'customer', $request);

                return response()->json($intent === 'open' ? ['url' => $launch] : ['gateway' => $gate])->withHeaders($headers);
            }
        }

        if (\App\Services\Cloud\ManagedCommunityCatalog::handles($service)
            && ($service->status !== 'active' || ! $instance?->isDelivered())) {
            return back()->withErrors(__('ui.cx_not_ready'));
        }
        if (\App\Services\Cloud\RobotGpuSales::handles($service)
            && ($service->isDead() || ! $instance?->isDelivered())) {
            return back()->withErrors(__('ui.cx_not_ready'));
        }

        if ($instance === null || ! $instance->hasPassword()) {
            return back()->withErrors(__('ui.cx_no_pass'));
        }
        if ($instance->provider === 'lightnode'
            && (! $instance->ready_notified_at || ! in_array($instance->status, ['running', 'off'], true))) {
            return back()->withErrors(__('ui.cx_not_ready'));
        }

        if ($instance->provider === 'arvan') {
            if ($service->status !== 'active' || $service->hourlyBillingHeld()
                || ArvanReinstall::busy($instance) || ArvanReinstall::inRescue($instance)) {
                return back()->withErrors(__('ui.cx_not_ready'));
            }
            $request->session()->flash('revealed_generation_'.$instance->id, ArvanReinstall::consoleGeneration($instance));
        }
        $password = $instance->password();
        if (! is_string($password) || $password === '') {
            return back()->withErrors(__('ui.cx_no_pass'));
        }

        // Retain the legacy marker for provisioning compatibility, not eligibility.
        $instance->update(['password_seen' => true]);
        $staff = $request->session()->has('impersonator_id');
        ActivityLog::forService($service, $staff ? 'impersonate' : 'password_reveal',
            'درخواست نمایش رمز ورود سرور ثبت شد.', $staff ? 'staff' : 'customer', $request);

        if ($intent !== null) {
            return response()->json(['password' => $password] + ($intent === 'launch' ? ['url' => $launch] : []))
                ->withHeaders($headers);
        }

        return redirect()->to(lroute('account.cloud.show', $service))
            ->with('revealed_root_password_'.$instance->id, $password)
            ->header('Cache-Control', 'no-store, private');
    }

    public function power(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        $result = app(\App\Services\Cloud\CloudPower::class)->execute($service, (string) $request->input('action'));
        return $result['ok'] ? back()->with('ok', $result['message']) : back()->withErrors($result['message']);
    }

    /**
     * نصبِ دوبارهٔ سیستم‌عامل یا نرم‌افزارِ آماده.
     *
     * ⚠️ **کلِ دیسک پاک می‌شود.** پس هم تأییدِ متنیِ صریح لازم است هم محدودیتِ
     * نرخِ سخت‌تر. رمزِ تازه هم برمی‌گردد و پرچمِ «دیده‌نشده» ری‌ست می‌شود تا
     * مشتری یک‌بار ببیندش.
     */
    public function rebuild(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($denied = $this->denyIfNotWritable($service)) {
            return $denied;
        }

        $data = $request->validate([
            'image' => ['required', 'string', 'max:64'],
            'confirm' => ['required', 'string'],
        ]);

        if (strtoupper(trim($data['confirm'])) !== 'DELETE') {
            return back()->withErrors(__('ui.cx_type_delete'));
        }

        $instance = $this->instanceOf($service);

        if ($instance === null) {
            return back()->withErrors(__('ui.cx_not_ready'));
        }

        if ($instance->provider === 'arvan') {
            if ($data['confirm'] !== 'DELETE' || $request->input('acknowledge') !== '1') {
                return back()->withErrors(__('ui.cx_type_delete'));
            }
            return $this->maintenance($request, $service, $instance, 'rebuild', $data['image']);
        }

        // ایمیج باید واقعاً روی همین زیرساخت **و همین معماری** باشد؛ ورودیِ
        // دلخواهِ کاربر را مستقیم به API نمی‌فرستیم. معماری از پلنِ همین سرویس
        // می‌آید — نصبِ دوبارهٔ یک سرورِ arm با ایمیجِ x86 رد می‌شود.
        $ref = $this->ops->rebuildImageRef($service, $data['image']);

        if ($ref === null) {
            return back()->withErrors(__('ui.cx_os_na'));
        }

        if ($limited = $this->rateLimit($service, 'rebuild', 3)) {
            return $limited;
        }

        $driver = $this->manager->forInstance($instance);

        if ($driver === null) {
            return back()->withErrors(__('ui.cx_op_na'));
        }

        $r = $driver->rebuild((string) $instance->provider_ref, $ref);

        if (! ($r['ok'] ?? false)) {
            $instance->update(['last_error' => mb_substr((string) $r['message'], 0, 500)]);

            return back()->withErrors(__('ui.cx_reinstall_fail', ['msg' => $this->safeMessage((string) $r['message'], $instance)]));
        }

        if ($r['pending'] ?? false) {
            $instance->update(['status' => 'building', 'last_error' => null]);
            $this->log($service, __('ui.act_cloud_reinstall', ['image' => $data['image']]));
            return back()->with('ok', __('ui.cx_async_accepted'));
        }

        $instance->fill(['status' => 'building', 'image_key' => $data['image'], 'last_error' => null]);

        if (filled($r['root_password'] ?? null)) {
            $instance->setPassword($r['root_password']);      // password_seen → false
        }

        $instance->save();

        $this->log($service, __('ui.act_cloud_reinstall', ['image' => $data['image']]));

        return back()->with('ok', __('ui.cx_reinstall_ok'));
    }

    public function rescue(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);
        if ($denied = $this->denyIfNotWritable($service)) { return $denied; }
        $vm = $this->instanceOf($service);
        $mode = $request->input('mode');
        if ($vm?->provider !== 'arvan' || ! in_array($mode, ['enter', 'exit'], true)
            || $request->input('confirm') !== '1') {
            return back()->withErrors(__('ui.cx_op_na'));
        }
        return $this->maintenance($request, $service, $vm, $mode);
    }

    private function maintenance(Request $request, Service $service, CloudInstance $vm, string $mode, ?string $image = null): RedirectResponse
    {
        $token = $request->input('reinstall_token');
        if (! PersianCloudSales::allows() || ! is_string($token) || strlen($token) !== 64 || $request->session()->has('impersonator_id')
            || Auth::guard('customer')->id() !== $service->customer_id) {
            return back()->withErrors(__('ui.cx_op_na'));
        }
        if ($limited = $this->rateLimit($service, $mode === 'rebuild' ? 'rebuild' : 'rescue', 3)) {
            return $limited;
        }
        $result = app(ArvanReinstall::class)->request($service, $vm, $token, $mode, $image);
        if ($result !== 'pending') {
            return back()->withErrors(__($result === 'image' ? 'ui.cx_os_na' : 'ui.cx_op_na'));
        }
        $request->session()->forget(['revealed_root_password_'.$vm->id, 'revealed_generation_'.$vm->id]);
        $this->log($service, $mode === 'rebuild' ? __('ui.act_cloud_reinstall', ['image' => $image])
            : ($mode === 'enter' ? 'درخواست ورود به حالت نجات' : 'درخواست خروج از حالت نجات'));
        return back()->with('ok', __('ui.cx_async_accepted'));
    }

    /** رمزِ تازهٔ root */
    public function resetPassword(Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($denied = $this->denyIfNotWritable($service)) {
            return $denied;
        }

        if ($limited = $this->rateLimit($service, 'password', 5)) {
            return $limited;
        }

        $instance = $this->instanceOf($service);
        $driver = $instance ? $this->manager->forInstance($instance) : null;

        if ($instance === null || $driver === null || blank($instance->provider_ref)) {
            return back()->withErrors(__('ui.cx_op_na'));
        }

        if ($instance->provider === 'arvan' && $instance->isWindows()) {
            return back()->withErrors(__('ui.cx_op_na'));
        }

        if (! ($this->manager->capabilitiesFor($instance)['reset_password'] ?? false)) {
            return back()->withErrors(__('ui.cx_op_na'));
        }

        if ($instance->provider === 'arvan') {
            if (request()->session()->has('impersonator_id') || Auth::guard('customer')->id() !== $service->customer_id) {
                return back()->withErrors(__('ui.cx_op_na'));
            }
            $state = app(ArvanReinstall::class)->resetPassword($service, $instance);
            if ($state === 'invalid') { return back()->withErrors(__('ui.cx_op_na')); }
            session()->forget(['revealed_root_password_'.$instance->id, 'revealed_generation_'.$instance->id]);
            $this->log($service, __('ui.act_cloud_rootpw'));
            return back()->with('ok', __($state === 'done' ? 'ui.cx_newpass_ok' : 'ui.cx_async_accepted'));
        }
        $r = $driver->resetPassword((string) $instance->provider_ref);

        if (($r['ok'] ?? false) && ($r['pending'] ?? false)) {
            $instance->update(['status' => 'building', 'last_error' => null]);
            $this->log($service, __('ui.act_cloud_rootpw'));
            return back()->with('ok', __('ui.cx_async_accepted'));
        }

        if (! ($r['ok'] ?? false) || blank($r['root_password'] ?? null)) {
            return back()->withErrors(__('ui.cx_newpass_fail', ['msg' => $this->safeMessage((string) ($r['message'] ?: '—'), $instance)]));
        }

        $instance->setPassword($r['root_password']);
        $instance->save();

        // رمز را در سرویس هم تازه می‌کنیم تا صفحهٔ فهرستِ سرویس‌ها همان را بگوید
        $service->forceFill(['password' => $r['root_password']])->save();

        $this->log($service, __('ui.act_cloud_rootpw'));

        if ($instance->provider === 'proxmox' && ! $instance->isWindows()) {
            return back()->with('ok', match (app()->getLocale()) {
                'en' => 'A new password was saved. Restart the server to apply it.',
                'tr' => 'Yeni şifre kaydedildi. Uygulamak için sunucuyu yeniden başlatın.',
                default => 'رمز تازه ذخیره شد؛ برای اعمال آن سرور را راه‌اندازی مجدد کنید.',
            });
        }

        return back()->with('ok', __('ui.cx_newpass_ok'));
    }

    /**
     * کنسولِ تحتِ وب — سه‌مرحله‌ای، تا آدرسِ زیرساخت هرگز در HTML نباشد.
     *
     * ۱) `console()`  : از زیرساخت آدرس می‌گیرد، در کشِ کوتاه‌عمر می‌گذارد و یک
     *                   **بلیتِ یک‌بارمصرف** می‌سازد، بعد به صفحهٔ نمایش می‌رود.
     * ۲) `consoleView()`: صفحهٔ کنسول روی **دامنهٔ خودمان** با noVNC خودمیزبان.
     * ۳) `consoleTicket()`: تنها جایی که آدرسِ واقعی برمی‌گردد — پاسخِ JSON
     *                   same-origin که بعد از یک بار خواندن **پاک می‌شود**.
     *
     * چرا این‌طور و نه یک `href` ساده: آدرسِ خامِ زیرساخت هم نامِ برند را لو
     * می‌داد هم شناسهٔ داخلیِ سرور، و در تاریخچهٔ مرورگر و لاگِ Cloudflare
     * می‌نشست. با بلیت، آدرس فقط یک بار و فقط به جاوااسکریپتِ همان صفحه می‌رسد.
     *
     * ⚠️ صداقتِ لازم: مرورگر در نهایت **مستقیم** به ماشینِ مجازیِ مشتری وصل
     * می‌شود، پس کسی که کنسولِ توسعه‌دهندهٔ مرورگر را باز کند می‌تواند میزبان را
     * ببیند. پنهان‌سازیِ کامل به یک رله‌ی WebSocket روی دامنهٔ خودمان نیاز دارد
     * (یک پروسهٔ همیشه‌روشن که cPanel نمی‌تواند نگه دارد). در HTML، هدرها،
     * تاریخچه و لینک‌ها هیچ نشانی نیست.
     */
    public function console(Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($denied = $this->denyIfNotWritable($service)) {
            return $denied;
        }

        if ($limited = $this->rateLimit($service, 'console', 10)) {
            return $limited;
        }

        $instance = $this->instanceOf($service);
        $driver = $instance ? $this->manager->forInstance($instance) : null;

        if ($instance === null || $driver === null || blank($instance->provider_ref)) {
            return back()->withErrors(__('ui.cx_console_na'));
        }

        if ($instance->provider === 'proxmox') {
            $broker = app(\App\Services\Cloud\ProxmoxConsoleBroker::class);
            if (! $broker->enabledFor($service)) {
                return back()->withErrors(__('ui.cx_console_na'));
            }
            $ticket = bin2hex(random_bytes(16));
            Cache::put($this->ticketKey($service, $ticket), [
                'proxmox_grant' => $broker->issue($service),
            ], now()->addSeconds(70));
            $this->log($service, __('ui.act_cloud_console'));
            return redirect()->to(lroute('account.cloud.console.view', [$service, 't' => $ticket]))
                ->header('Cache-Control', 'no-store, private');
        }

        if ($instance->provider === 'vpstc') {
            $broker = app(\App\Services\Cloud\VpsTcConsoleBroker::class);
            if (! $broker->enabledFor($service)) { return back()->withErrors(__('ui.cx_console_na')); }
            $target = $broker->issue($service, app()->getLocale());
            $this->log($service, __('ui.act_cloud_console'));
            return redirect()->away($target)->header('Cache-Control', 'no-store, private')
                ->header('Referrer-Policy', 'no-referrer');
        }

        if ($instance->provider === 'arvan') {
            $broker = app(\App\Services\Cloud\ArvanConsoleBroker::class);
            if (! $broker->enabledFor($service) || ! $broker->eligible($service)) {
                return back()->withErrors(__('ui.cx_console_na'));
            }
        }

        $consoleSnapshot = [
            'customer' => (int) $service->customer_id,
            'instance' => (int) $instance->id,
            'ref' => (string) $instance->provider_ref,
        ];
        if ($instance->provider === 'arvan') {
            $consoleSnapshot['generation'] = ArvanReinstall::consoleGeneration($instance);
            if (! $consoleSnapshot['generation']) { return back()->withErrors(__('ui.cx_console_na')); }
        }
        $r = $driver->console($consoleSnapshot['ref']);

        if (! ($r['ok'] ?? false) || blank($r['url'] ?? null)) {
            return back()->withErrors($this->safeMessage(
                (string) ($r['message'] ?: __('panel.cloud_console_unavailable')), $instance
            ));
        }

        // بلیت: تصادفی، کوتاه‌عمر، و گره‌خورده به همین سرویس تا با بلیتِ سرویسِ
        // دیگری قابلِ استفاده نباشد.
        if ($instance->provider === 'arvan') {
            $broker = app(\App\Services\Cloud\ArvanConsoleBroker::class);
            if ($broker->enabledFor($service) && $broker->eligible($service)) {
                $target = $broker->issue($service, $r['url'], $consoleSnapshot);
                $this->log($service, __('ui.act_cloud_console'));
                return redirect()->away($target)->header('Cache-Control', 'no-store, private')
                    ->header('Referrer-Policy', 'no-referrer');
            }
            return back()->withErrors(__('ui.cx_console_na'));
        }

        $ticket = bin2hex(random_bytes(16));

        Cache::put(
            $this->ticketKey($service, $ticket),
            ['url' => $r['url'], 'password' => $r['password'] ?? null],
            now()->addSeconds(90)
        );

        $this->log($service, __('ui.act_cloud_console'));

        return redirect()->to(lroute('account.cloud.console.view', [$service, 't' => $ticket]));
    }

    /** صفحهٔ کنسول — روی دامنهٔ خودمان، با noVNC خودمیزبان (CSP اجازهٔ CDN نمی‌دهد) */
    public function consoleView(Request $request, Service $service): View|RedirectResponse
    {
        $this->ownedService($service);

        $ticket = (string) $request->query('t', '');

        if ($ticket === '' || ! Cache::has($this->ticketKey($service, $ticket))) {
            return redirect()->to(lroute('account.cloud.show', $service))
                ->withErrors(__('ui.cx_console_expired'));
        }

        return view('account.cloud-console', AccountController::shell('servers') + [
            'service' => $service,
            'instance' => $this->instanceOf($service),
            'ticket' => $ticket,
        ]);
    }

    /**
     * بلیت را **یک بار** به آدرسِ واقعی تبدیل می‌کند و بعد پاکش می‌کند.
     *
     * `pull` نه `get`: اگر آدرس در کش بماند، بازکردنِ دوبارهٔ تبِ کنسول با همان
     * بلیت کار می‌کند و «یک‌بارمصرف» فقط یک ادعا می‌شود.
     */
    public function consoleTicket(Request $request, Service $service): JsonResponse
    {
        $this->ownedService($service);

        $data = Cache::pull(
            $this->ticketKey($service, (string) $request->query('t', ''))
        );

        if (is_array($data) && is_string($data['proxmox_grant'] ?? null)) {
            $ready = app(\App\Services\Cloud\ProxmoxConsoleBroker::class)->prepare($service, $data['proxmox_grant']);
            if (! $ready) {
                return response()->json(['ok' => false, 'message' => __('panel.cloud_console_unavailable')], 503)
                    ->header('Cache-Control', 'no-store, private');
            }
            return response()->json(['ok' => true] + $ready)
                ->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
        }

        if (! is_array($data) || blank($data['url'] ?? null)) {
            return response()->json(['ok' => false, 'message' => __('panel.cloud_console_expired')], 410);
        }

        return response()->json([
            'ok' => true,
            'url' => $data['url'],
            'password' => $data['password'],
        ])->header('Cache-Control', 'no-store');
    }

    private function ticketKey(Service $service, string $ticket): string
    {
        return 'cloud-console:'.$service->id.':'.$ticket;
    }

    // ───────────────────────── کمکی ─────────────────────────

    // ────────────────── اکانت‌های تونلِ TCP ──────────────────

    /**
     * صدورِ یک اکانتِ تازهٔ «WireGuard روی TCP» برای این سرور.
     *
     * چرا این‌جا و نه روی روتر: پنل به روترِ مشتری راه ندارد (سرویسِ SSHـش با
     * `available-from` بسته است و API خاموش). پس پنل کلید را می‌سازد، کانفیگِ
     * کاربر را تحویل می‌دهد و **یک خط دستور** می‌دهد که مشتری در ترمینالِ روترِ
     * خودش اجرا می‌کند. وقتی دسترسیِ API فراهم شد، فقط همان یک خط خودکار
     * می‌شود و بقیهٔ این جریان دست‌نخورده می‌ماند.
     *
     * 🔴 کلیدِ خصوصی ذخیره نمی‌شود. یک‌بار در پاسخِ همین درخواست دیده می‌شود و
     * می‌رود — مثلِ «نمایشِ یک‌بارهٔ رمزِ روت». در `meta` فقط نام، آدرس و کلیدِ
     * عمومی می‌ماند، که هیچ‌کدام رازِ قابلِ‌سوءاستفاده نیستند.
     */
    public function issueTunnelAccount(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($resp = $this->denyIfNotWritable($service)) {
            return $resp;
        }

        $instance = $this->instanceOf($service);
        $tunnel = TunnelProfile::fromInstance($instance);

        if ($tunnel === null) {
            return back()->withErrors(__('ui.cx_tunnel_na'));
        }

        if ($resp = $this->rateLimit($service, 'tunnel', 10)) {
            return $resp;
        }

        if (count($tunnel->peers()) >= TunnelProfile::MAX_PEERS) {
            return back()->withErrors(
                __('panel.tunnel_cap', ['n' => fa_num(TunnelProfile::MAX_PEERS)])
            );
        }

        $name = strtolower(trim((string) $request->input('name')));

        if (! preg_match('~^[a-z0-9][a-z0-9_-]{1,23}$~', $name)) {
            return back()->withErrors(__('ui.cx_tun_name_bad'));
        }

        if (! $tunnel->nameIsFree($name)) {
            return back()->withErrors(__('ui.cx_tun_dup'));
        }

        $ip = trim((string) $request->input('ip')) ?: (string) $tunnel->nextIp();

        if (! $tunnel->ipInSubnet($ip)) {
            return back()->withErrors(__('ui.cx_tun_ip_range'));
        }

        if (! $tunnel->ipIsFree($ip)) {
            return back()->withErrors(__('ui.cx_tun_ip_used'));
        }

        $keys = WireGuardKey::generate();

        $tunnel->addPeer($name, $ip, $keys['public']);

        $agented = $this->dispatchTunnelJob($service, TunnelJob::OP_ADD, $name, $ip, $keys['public']);

        $this->log($service, __('ui.act_cloud_tun_new', ['name' => $name, 'ip' => $ip]));

        // یک‌بارمصرف: کلیدِ خصوصی و کانفیگ فقط در همین flash می‌مانَد.
        return back()->with('tunnel_issued', [
            'name' => $name,
            'ip' => $ip,
            // ⚠️ دستور حتی در حالتِ ایجنت هم می‌ماند: ایجنت ممکن است خاموش باشد
            //    و این تنها راهِ نجاتِ مشتری در همان لحظه است.
            'command' => $tunnel->routerAddCommand($name, $ip, $keys['public']),
            'agented' => $agented,
            'config' => $tunnel->configJson($ip, $keys['private']),
            'legacy' => $tunnel->configJson($ip, $keys['private'], 'legacy'),
            'file' => 'tunnel-'.$name.'.json',
        ])->with('ok', $agented
            ? __('ui.cx_tun_created_agent', ['name' => $name])
            : __('ui.cx_tun_created', ['name' => $name]));
    }

    /**
     * حذفِ یک اکانت از فهرست + دستورِ حذفِ متناظر برای روتر.
     *
     * حذف از فهرستِ پنل به‌تنهایی دسترسی را قطع نمی‌کند؛ تا وقتی peer روی روتر
     * هست کار می‌کند. برای همین پیام، دستورِ حذف را هم برمی‌گرداند و صریح
     * می‌گوید که اجرای آن لازم است.
     */
    public function removeTunnelAccount(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($resp = $this->denyIfNotWritable($service)) {
            return $resp;
        }

        $instance = $this->instanceOf($service);
        $tunnel = TunnelProfile::fromInstance($instance);

        if ($tunnel === null) {
            return back()->withErrors(__('ui.cx_tunnel_na'));
        }

        if ($resp = $this->rateLimit($service, 'tunnel-del', 20)) {
            return $resp;
        }

        $name = strtolower(trim((string) $request->input('name')));

        if ($name === '' || ! $tunnel->removePeer($name)) {
            return back()->withErrors(__('ui.cx_tun_missing'));
        }

        $agented = $this->dispatchTunnelJob($service, TunnelJob::OP_REMOVE, $name);

        $this->log($service, __('ui.act_cloud_tun_del', ['name' => $name]));

        return back()
            ->with('tunnel_removed', $tunnel->routerRemoveCommand($name))
            ->with('tunnel_removed_agented', $agented)
            ->with('ok', $agented
                ? __('ui.cx_tun_deleted_agent', ['name' => $name])
                : __('ui.cx_tun_deleted', ['name' => $name]));
    }

    /**
     * ثبتِ ایجنتِ روتر — «از این به بعد خودش انجام بده».
     *
     * 🔴 توکن فقط همین یک بار دیده می‌شود و در flash می‌نشیند. ذخیره‌اش در
     * دیتابیس به‌شکلِ خوانا وسوسه‌کننده است («اگر مشتری گمش کرد») ولی همان
     * توکن روی روترِ مشتری زندگی می‌کند — جایی که نه وصله‌اش می‌کنیم نه لاگش
     * را می‌بینیم. صدورِ دوباره ارزان است؛ نگه‌داشتنِ نسخهٔ خوانا نیست.
     *
     * ⚠️ صدورِ دوباره توکنِ قبلی را می‌کُشد و متنِ صفحه صریح همین را می‌گوید.
     * وگرنه مشتری روی دکمه می‌زند تا «دوباره ببیندش» و روترِ زنده‌اش را قطع
     * می‌کند، بی‌آنکه بفهمد چرا از فردا اکانت‌ها ساخته نمی‌شوند.
     */
    public function enrollTunnelAgent(Request $request, Service $service): RedirectResponse
    {
        $this->ownedService($service);

        if ($resp = $this->denyIfNotWritable($service)) {
            return $resp;
        }

        $tunnel = TunnelProfile::fromInstance($this->instanceOf($service));

        if ($tunnel === null) {
            return back()->withErrors(__('ui.cx_tunnel_na'));
        }

        if ($resp = $this->rateLimit($service, 'tunnel-agent', 5)) {
            return $resp;
        }

        $existed = TunnelAgent::where('service_id', $service->id)->exists();

        [, $plain] = TunnelAgent::issueFor((int) $service->id);

        $this->log($service, $existed ? __('ui.act_cloud_agent_re') : __('ui.act_cloud_agent_new'));

        $base = rtrim(url('/agent/tunnel'), '/');

        return back()->with('tunnel_agent', [
            'replaced' => $existed,
            'lines' => [
                '/tool fetch url="'.$base.'/install" http-header-field="X-Agent-Token: '.$plain.'" dst-path=snet-agent.rsc',
                '/import file-name=snet-agent.rsc',
            ],
        ])->with('ok', $existed
            ? __('ui.cx_agent_reissued')
            : __('ui.cx_agent_enrolled'));
    }

    /**
     * اگر ایجنتی هست، کار را در صفش بگذار. `true` یعنی گذاشته شد.
     *
     * 🔴 بی‌ایجنت هیچ ردیفی ساخته نمی‌شود. صفی که هیچ‌کس از آن برنمی‌دارد فقط
     * انبوهی کارِ «منتظر» می‌سازد که ۲۴ ساعت بعد `failed` می‌شوند — یعنی به
     * مشتریِ بی‌ایجنت خبرِ خرابی می‌دادیم برای کاری که او از اول قرار بود دستی
     * انجام دهد.
     */
    private function dispatchTunnelJob(Service $service, string $op, string $name, ?string $ip = null, ?string $pub = null): bool
    {
        if (! TunnelAgent::where('service_id', $service->id)->exists()) {
            return false;
        }

        TunnelJob::enqueue((int) $service->id, $op, $name, $ip, $pub);

        return true;
    }

    /**
     * محدودیتِ نرخ بر پایهٔ سرویس، نه IP.
     *
     * چرا سرویس: مشتری با موبایل و لپ‌تاپ دو IP دارد ولی سرور یکی است. سقف روی
     * IP، یک کاربر با شبکهٔ متغیر را بی‌دلیل می‌بندد و در عوض جلوی سیلِ
     * درخواست به یک سرور را نمی‌گیرد.
     */
    private function rateLimit(Service $service, string $action, int $perMinute): ?RedirectResponse
    {
        $key = 'cloud:'.$action.':'.$service->id;

        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors(__('ui.cx_throttle', ['sec' => fa_num($seconds)]));
        }

        RateLimiter::hit($key, 60);

        return null;
    }

    private function log(Service $service, string $text): void
    {
        try {
            ActivityLog::record($service->customer_id, 'service',
                __('ui.act_cloud_evt', ['id' => $service->id, 'text' => $text]), null, 'customer');
        } catch (\Throwable) {
            // لاگ نباید عملیات را بشکند
        }
    }
}
