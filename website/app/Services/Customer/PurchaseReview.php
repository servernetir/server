<?php

namespace App\Services\Customer;

use App\Http\Controllers\Account\{BuilderCheckoutController, CloudStoreController, DomainController, GpuCapacityController, StoreController};
use App\Http\Controllers\Api\DomainApiController;
use App\Http\Controllers\GpuOrderController;
use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A support hold applies only to new orders. Ticket state is customer-editable. */
final class PurchaseReview
{
    private const ORDERS = [
        \App\Http\Controllers\LicenseCheckoutController::class.'@order',
        CloudStoreController::class.'@order',
        GpuOrderController::class.'@complete',
        GpuCapacityController::class.'@replaceAlternative',
        GpuCapacityController::class.'@confirmPrice',
        StoreController::class.'@order',
        BuilderCheckoutController::class.'@order',
        DomainController::class.'@order',
        DomainController::class.'@transferOrder',
        DomainApiController::class.'@register',
    ];

    public static function denial(Request $request, Customer $customer): ?Response
    {
        $action = $request->route()?->getActionName();
        if (! in_array($action, self::ORDERS, true)) {
            return null;
        }

        // Read the current decision before checkout, including for previously issued API tokens.
        $review = Setting::query()->whereKey('purchase_review_ticket_'.$customer->getKey())->value('value');
        if (blank($review)) {
            return null;
        }

        $message = match (app()->getLocale()) {
            'fa' => 'خرید سرویس جدید تا پایان بررسی پشتیبانی متوقف است. لطفاً در تیکت خود پاسخ دهید.',
            'tr' => 'Destek incelemesi tamamlanana kadar yeni sipariş veremezsiniz. Lütfen destek talebinizi yanıtlayın.',
            'ru' => 'Новые заказы временно недоступны до окончания проверки. Ответьте в обращении в службу поддержки.',
            'az' => 'Dəstək yoxlaması bitənədək yeni sifarişlər dayandırılıb. Zəhmət olmasa, dəstək sorğunuza cavab verin.',
            'fr' => 'Les nouvelles commandes sont suspendues pendant la vérification. Merci de répondre dans votre ticket.',
            'ar' => 'تم إيقاف الطلبات الجديدة مؤقتًا لحين انتهاء مراجعة فريق الدعم. يُرجى الرد في تذكرة الدعم.',
            default => 'New orders are paused during our review. Please reply in your support ticket.',
        };

        if ($request->expectsJson() || $action === DomainApiController::class.'@register') {
            return response()->json(['ok' => false, 'error' => 'purchase_review', 'message' => $message], 403);
        }

        return response($message, 403, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
