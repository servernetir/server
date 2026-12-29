<?php

namespace App\Http\Controllers\Account;

use App\Models\CloudInstance;
use App\Models\Service;
use App\Services\Cloud\ArvanClient;
use App\Services\Customer\PersianCloudSales;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

final class IranCloudActivityController
{
    private const LABELS = [
        'start' => 'روشن کردن', 'stop' => 'خاموش کردن', 'create' => 'ساخت سرور',
        'reboot' => 'راه‌اندازی دوباره', 'reset' => 'بازنشانی', 'rebuild' => 'نصب سیستم‌عامل',
        'rescue' => 'ورود به حالت نجات', 'unrescue' => 'خروج از حالت نجات',
        'resize' => 'تغییر منابع', 'change_password' => 'تغییر رمز',
        'create_image' => 'ایجاد تصویر', 'attach_volume' => 'اتصال دیسک',
        'detach_volume' => 'جداسازی دیسک', 'snapshot' => 'ثبت اسنپ‌شات',
    ];

    public function __invoke(Service $service, ArvanClient $client): JsonResponse
    {
        $owner = auth('customer')->user();
        abort_unless($owner && $owner->id === $service->customer_id && PersianCloudSales::allows($owner)
            && ! $service->isDead() && $service->cloudPlan?->provider === 'arvan', 404);
        $vm = CloudInstance::where('service_id', $service->id)->where('provider', 'arvan')->first();
        abort_unless($vm && $vm->isDelivered() && filled($vm->provider_ref), 404);
        $key = hash('sha256', implode('|', [$service->id, $owner->id, $vm->id, $vm->provider_ref]));
        $items = Cache::remember('ir-cloud-events:'.$key, 45, function () use ($client, $vm) {
            $result = [];
            foreach ($client->customerActivity($vm->provider_ref) as $row) {
                if (! isset(self::LABELS[$row['action']])) { continue; }
                $result[] = ['label' => self::LABELS[$row['action']], 'at' => $row['start_time'],
                    'success' => $row['success']];
            }
            return $result;
        });
        return response()->json(['items' => $items])->header('Cache-Control', 'private, no-store');
    }
}
