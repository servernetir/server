<?php

namespace App\Support;

final class RobotFundingCopy
{
    public static function title(string $locale): string
    {
        return match ($locale) {
            'fa' => 'شارژ کیف پول برای سفارش سرور اختصاصی',
            'tr' => 'Fiziksel sunucu siparişi için cüzdan yüklemesi',
            'ru' => 'Пополнение кошелька для заказа выделенного сервера',
            'az' => 'Fiziki server sifarişi üçün balansın artırılması',
            'fr' => 'Recharge du portefeuille pour un serveur dédié',
            'ar' => 'شحن المحفظة لطلب خادم مخصص',
            default => 'Wallet top-up for a dedicated server order',
        };
    }

    public static function note(string $locale): string
    {
        return match ($locale) {
            'fa' => 'سرور رزرو نمی‌شود. پس از پرداخت، قیمت و موجودی بررسی و کل مبلغ سفارش خودکار از کیف پول کسر می‌شود. در صورت تغییر قیمت، اتمام موجودی یا پرداخت پس از ۱۵ دقیقه، مبلغ در کیف پول می‌ماند.',
            'tr' => 'Rezervasyon yapılmaz. Ödeme sonrası fiyat ve stok kontrol edilir, tutarın tamamı cüzdandan otomatik çekilir. Değişiklik olursa veya 15 dakika sonra öderseniz para cüzdanda kalır.',
            'ru' => 'Брони нет. После оплаты проверим цену и наличие и автоматически спишем всю сумму с кошелька. Если условия изменятся или вы заплатите позже чем через 15 минут, деньги останутся в кошельке.',
            'az' => 'Server rezerv edilmir. Ödənişdən sonra qiymət və mövcudluq yoxlanır, tam məbləğ avtomatik çıxılır. Dəyişiklik olarsa və ya 15 dəqiqədən sonra ödəsəniz, pul balansda qalır.',
            'fr' => 'Sans réservation. Après paiement, nous vérifions prix et stock puis débitons automatiquement le total du portefeuille. En cas de changement ou de paiement après 15 min, les fonds y restent.',
            'ar' => 'لا يُحجز الخادم. بعد الدفع نتحقق من السعر والتوفر ثم نخصم كامل المبلغ تلقائيًا من محفظتك. إذا تغير السعر أو نفد المخزون أو دفعت بعد ١٥ دقيقة يبقى المبلغ في محفظتك.',
            default => 'No reservation. After payment we recheck price and stock, then automatically debit the full order from your wallet. If either changes or you pay after 15 minutes, funds stay in your wallet.',
        };
    }

    public static function credit(string $locale): string
    {
        return match ($locale) {
            'fa' => 'پرداخت تأیید شد، اما سفارش سرور انجام نشد. مبلغ در کیف پول شماست. پیش از تلاش دوباره، قیمت و موجودی را بررسی کنید.',
            'tr' => 'Ödemeniz onaylandı ancak sunucu siparişi tamamlanamadı. Tutar cüzdanınızda kaldı. Yeniden denemeden önce fiyatı ve stok durumunu kontrol edin.',
            'ru' => 'Платёж подтверждён, но оформить заказ не удалось. Средства остались в кошельке. Перед повторной попыткой проверьте цену и наличие сервера.',
            'az' => 'Ödəniş təsdiqləndi, amma server sifarişi tamamlanmadı. Məbləğ balansınızda qaldı. Yenidən cəhd etməzdən əvvəl qiyməti və mövcudluğu yoxlayın.',
            'fr' => 'Paiement confirmé. La commande du serveur n’a pas abouti. Vos fonds restent dans votre portefeuille. Vérifiez le prix et la disponibilité avant de réessayer.',
            'ar' => 'تأكّد الدفع لكن لم يكتمل طلب الخادم. بقي المبلغ في محفظتك. راجع السعر والتوفر قبل المحاولة مرة أخرى.',
            default => 'Payment confirmed. The server order could not be completed. Your funds remain in your wallet. Check the price and availability before trying again.',
        };
    }

    public static function queued(string $locale): string
    {
        return match ($locale) {
            'fa' => 'سفارش ثبت شد. روند آماده‌سازی سرور را در پنل کاربری پیگیری کنید.',
            'tr' => 'Siparişiniz alındı. Kurulumu hesabınızdan takip edin.',
            'ru' => 'Заказ оформлен. Следите за подготовкой сервера в личном кабинете.',
            'az' => 'Sifariş qeydə alındı. Serverin hazırlanmasını hesabınızdan izləyin.',
            'fr' => 'Commande enregistrée. Suivez la préparation du serveur dans votre espace client.',
            'ar' => 'سُجّل طلبك. تابع تجهيز الخادم في حسابك.',
            default => 'Order registered. Track setup in your account.',
        };
    }

    public static function servers(string $locale): string
    {
        return match ($locale) {
            'fa' => 'سرورهای من',
            'tr' => 'Sunucularım',
            'ru' => 'Мои серверы',
            'az' => 'Serverlərim',
            'fr' => 'Mes serveurs',
            'ar' => 'خوادمي',
            default => 'My servers',
        };
    }
}
