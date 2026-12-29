<?php

namespace App\Support;

final class RobotAuctionCopy
{
    public static function forLocale(string $locale): array
    {
        $index = ['fa' => 0, 'en' => 1, 'tr' => 2, 'ru' => 3, 'az' => 4, 'fr' => 5, 'ar' => 6][$locale] ?? 1;

        return array_map(static fn (array $translations) => $translations[$index], [
            'title' => ['مزایده سرور اختصاصی', 'Dedicated server auction', 'Fiziksel sunucu müzayedesi', 'Аукцион выделенных серверов', 'Fiziki server hərracı', 'Enchères de serveurs dédiés', 'مزاد الخوادم المخصصة'],
            'intro' => ['قیمت بعضی سرورها به‌مرور کاهش می‌یابد. هر سرور فقط یک خریدار دارد و با اولین خرید از فهرست خارج می‌شود.', 'Some prices drop over time. Each machine is unique and leaves the list as soon as someone buys it.', 'Bazı fiyatlar zamanla düşer. Her sunucudan yalnızca bir tane vardır ve satılınca listeden çıkar.', 'Некоторые цены со временем снижаются. Каждый сервер доступен в одном экземпляре и исчезает из списка после покупки.', 'Bəzi qiymətlər zamanla azalır. Hər serverdən yalnız bir ədəd var və satıldıqda siyahıdan çıxır.', 'Certains prix baissent au fil du temps. Chaque serveur est unique et quitte la liste dès son achat.', 'تنخفض بعض الأسعار مع الوقت. كل خادم متاح لمشترٍ واحد ويختفي من القائمة فور بيعه.'],
            'live' => ['زنده', 'Live', 'Canlı', 'В эфире', 'Canlı', 'En direct', 'مباشر'],
            'offers' => ['سرور موجود', 'Available servers', 'Mevcut sunucular', 'Доступно серверов', 'Mövcud serverlər', 'Serveurs disponibles', 'الخوادم المتاحة'],
            'least' => ['کمترین قیمت ماهانه', 'Lowest monthly price', 'En düşük aylık fiyat', 'Минимум в месяц', 'Ən aşağı aylıq qiymət', 'Prix mensuel minimal', 'أقل سعر شهري'],
            'updated' => ['آخرین دریافت', 'Last update', 'Son güncelleme', 'Обновлено', 'Son yeniləmə', 'Mise à jour', 'آخر تحديث'],
            'refresh' => ['بررسی هر ۳۰ ثانیه', 'Checked every 30 seconds', '30 saniyede bir kontrol', 'Проверка каждые 30 секунд', 'Hər 30 saniyədə yoxlanılır', 'Vérification toutes les 30 s', 'تحديث كل 30 ثانية'],
            'all' => ['همه', 'All', 'Tümü', 'Все', 'Hamısı', 'Tous', 'الكل'],
            'saved' => ['ذخیره‌شده‌ها', 'Saved', 'Kaydedilenler', 'Избранное', 'Yadda saxlanılanlar', 'Favoris', 'المحفوظة'],
            'save' => ['ذخیره', 'Save', 'Kaydet', 'Сохранить', 'Yadda saxla', 'Enregistrer', 'حفظ'],
            'compare' => ['مقایسه', 'Compare', 'Karşılaştır', 'Сравнить', 'Müqayisə', 'Comparer', 'مقارنة'],
            'compare3' => ['حداکثر ۳ سرور را انتخاب کنید.', 'Choose up to 3 servers.', 'En fazla 3 sunucu seçin.', 'Выберите до 3 серверов.', 'Ən çox 3 server seçin.', 'Choisissez jusqu’à 3 serveurs.', 'اختر 3 خوادم كحد أقصى.'],
            'search' => ['جستجوی پردازنده، دیسک یا دیتاسنتر', 'Search CPU, drive or data center', 'İşlemci, disk veya veri merkezi ara', 'Поиск по CPU, диску или ЦОД', 'Prosessor, disk və ya məlumat mərkəzi axtarın', 'Rechercher un CPU, un disque ou un centre', 'ابحث عن معالج أو قرص أو مركز بيانات'],
            'country' => ['کشور', 'Country', 'Ülke', 'Страна', 'Ölkə', 'Pays', 'الدولة'],
            'de' => ['آلمان', 'Germany', 'Almanya', 'Германия', 'Almaniya', 'Allemagne', 'ألمانيا'],
            'fi' => ['فنلاند', 'Finland', 'Finlandiya', 'Финляндия', 'Finlandiya', 'Finlande', 'فنلندا'],
            'dc' => ['دیتاسنتر', 'Data center', 'Veri merkezi', 'Дата-центр', 'Məlumat mərkəzi', 'Centre de données', 'مركز البيانات'],
            'cores' => ['هسته', 'Cores', 'Çekirdek', 'Ядра', 'Nüvələr', 'Cœurs', 'الأنوية'],
            'ram' => ['حافظه', 'Memory', 'Bellek', 'Память', 'Yaddaş', 'Mémoire', 'الذاكرة'],
            'disk' => ['دیسک', 'Storage', 'Disk', 'Диски', 'Disk', 'Stockage', 'التخزين'],
            'max' => ['سقف قیمت ماهانه', 'Max. monthly price', 'En yüksek aylık fiyat', 'Лимит в месяц', 'Aylıq qiymət həddi', 'Plafond mensuel', 'أعلى سعر شهري'],
            'reset' => ['پاک کردن فیلترها', 'Clear filters', 'Filtreleri temizle', 'Сбросить фильтры', 'Filtrləri sıfırla', 'Effacer les filtres', 'مسح الفلاتر'],
            'filters' => ['فیلترها', 'Filters', 'Filtreler', 'Фильтры', 'Filtrlər', 'Filtres', 'الفلاتر'],
            'sort' => ['مرتب‌سازی', 'Sort', 'Sırala', 'Сортировка', 'Sırala', 'Trier', 'ترتيب'],
            'price' => ['ارزان‌ترین', 'Lowest price', 'En düşük fiyat', 'Сначала дешевле', 'Ən ucuz', 'Prix croissant', 'الأقل سعرًا'],
            'soon' => ['نزدیک‌ترین کاهش', 'Next drop first', 'En yakın indirim', 'Ближайшее снижение', 'Ən yaxın endirim', 'Prochaine baisse', 'أقرب انخفاض'],
            'new' => ['جدیدترین', 'Newest', 'En yeni', 'Сначала новые', 'Ən yeni', 'Plus récents', 'الأحدث'],
            'drop' => ['بیشترین افت امروز', 'Biggest drop today', 'Bugünün en büyük düşüşü', 'Снижение за сегодня', 'Günün ən böyük enişi', 'Plus forte baisse du jour', 'أكبر انخفاض اليوم'],
            'next' => ['کاهش بعدی', 'Next drop', 'Sonraki düşüş', 'Следующее снижение', 'Növbəti endirim', 'Prochaine baisse', 'الانخفاض التالي'],
            'monthly' => ['اجاره ماهانه', 'Monthly rent', 'Aylık kira', 'Аренда в месяц', 'Aylıq icarə', 'Loyer mensuel', 'الإيجار الشهري'],
            'setup' => ['راه‌اندازی', 'Setup fee', 'Kurulum', 'Установка', 'Quraşdırma', 'Installation', 'رسوم الإعداد'],
            'free' => ['رایگان', 'Free', 'Ücretsiz', 'Бесплатно', 'Pulsuz', 'Offerte', 'مجانًا'],
            'buy' => ['بررسی و خرید', 'Review & order', 'İncele ve sipariş ver', 'К заказу', 'Yoxla və sifariş et', 'Voir et commander', 'مراجعة وطلب'],
            'pending' => ['خرید هنوز فعال نیست', 'Ordering unavailable', 'Sipariş kapalı', 'Заказ недоступен', 'Sifariş bağlıdır', 'Commande indisponible', 'الطلب غير متاح'],
            'details' => ['تاریخچه و هشدار', 'History & alert', 'Geçmiş ve uyarı', 'История и уведомления', 'Tarixçə və bildiriş', 'Historique et alerte', 'السجل والتنبيه'],
            'history' => ['تاریخچه قیمت ماهانه', 'Monthly price history', 'Aylık fiyat geçmişi', 'История месячной цены', 'Aylıq qiymət tarixçəsi', 'Historique du prix mensuel', 'سجل السعر الشهري'],
            'target' => ['قیمت هدف', 'Target price', 'Hedef fiyat', 'Целевая цена', 'Hədəf qiyməti', 'Prix cible', 'السعر المستهدف'],
            'hint' => ['هشدار فقط در همین مرورگر و هنگام باز بودن صفحه نمایش داده می‌شود.', 'Alerts appear in this browser only while the page is open.', 'Uyarılar yalnızca sayfa açıkken bu tarayıcıda gösterilir.', 'Уведомления видны только в этом браузере, пока страница открыта.', 'Bildirişlər yalnız bu brauzerdə səhifə açıq olduqda görünür.', 'Les alertes s’affichent uniquement dans ce navigateur lorsque cette page est ouverte.', 'تظهر التنبيهات في هذا المتصفح فقط أثناء فتح الصفحة.'],
            'reached' => ['به قیمت هدف رسید', 'Target reached', 'Hedefe ulaşıldı', 'Цена достигнута', 'Hədəfə çatdı', 'Seuil atteint', 'تم بلوغ السعر'],
            'remove' => ['حذف هشدار', 'Remove alert', 'Uyarıyı sil', 'Удалить уведомление', 'Bildirişi sil', 'Supprimer l’alerte', 'إزالة التنبيه'],
            'close' => ['بستن', 'Close', 'Kapat', 'Закрыть', 'Bağla', 'Fermer', 'إغلاق'],
            'more' => ['نمایش بیشتر', 'Show more', 'Daha fazla göster', 'Показать ещё', 'Daha çox göstər', 'Afficher plus', 'عرض المزيد'],
            'stale' => ['در حال دریافت موجودی جدید هستیم. تا تأیید قیمت، خرید موقتاً بسته است.', 'Refreshing inventory. Orders are paused until prices are confirmed.', 'Stok yenileniyor. Fiyatlar doğrulanana kadar siparişler duraklatıldı.', 'Обновляем список. До подтверждения цен заказы приостановлены.', 'Stok yenilənir. Qiymətlər təsdiqlənənədək sifarişlər dayandırılıb.', 'Actualisation du stock. Les commandes reprendront dès confirmation des prix.', 'يجري تحديث المخزون. تتوقف الطلبات مؤقتًا حتى تأكيد الأسعار.'],
            'empty' => ['فعلاً سروری در مزایده نیست.', 'There are no servers at auction right now.', 'Şu anda açık artırmada sunucu yok.', 'Сейчас на аукционе нет серверов.', 'Hazırda hərracda server yoxdur.', 'Aucun serveur aux enchères pour le moment.', 'لا توجد خوادم في المزاد حاليًا.'],
            'none' => ['موردی با این انتخاب پیدا نشد.', 'No servers match your selection.', 'Seçiminize uygun sunucu yok.', 'Нет подходящих серверов.', 'Uyğun server tapılmadı.', 'Aucun serveur ne correspond.', 'لا توجد نتائج مطابقة.'],
            'sold' => ['این پیشنهاد دیگر در دسترس نیست.', 'This offer is no longer available.', 'Bu teklif artık mevcut değil.', 'Это предложение больше недоступно.', 'Bu təklif artıq mövcud deyil.', 'Cette offre n’est plus disponible.', 'لم يعد هذا العرض متاحًا.'],
            'allOffers' => ['همه سرورهای مزایده‌ای', 'See all auction servers', 'Tüm açık artırma sunucuları', 'Все серверы аукциона', 'Bütün hərrac serverləri', 'Toutes les enchères', 'جميع خوادم المزاد'],
            'terms' => ['انتخاب سرور به معنی رزرو نیست. قیمت و موجودی قبل از سفارش دوباره بررسی می‌شود. زمان تحویل به آماده‌سازی سخت‌افزار و نصب سیستم‌عامل بستگی دارد.', 'Selecting a server does not reserve it. Price and availability are checked again before ordering. Delivery depends on hardware preparation and OS installation.', 'Sunucuyu seçmek rezervasyon oluşturmaz. Fiyat ve stok siparişten önce tekrar kontrol edilir. Teslim süresi donanım ve işletim sistemi kurulumuna bağlıdır.', 'Выбор сервера не резервирует его. Перед заказом мы повторно проверяем цену и наличие. Срок выдачи зависит от подготовки оборудования и установки ОС.', 'Server seçimi rezervasiya yaratmır. Sifarişdən əvvəl qiymət və mövcudluq yenidən yoxlanılır. Təhvil vaxtı avadanlığın hazırlanması və sistemin quraşdırılmasından asılıdır.', 'La sélection ne réserve pas le serveur. Nous revérifions le prix et la disponibilité avant la commande. Le délai dépend de la préparation du matériel et de l’installation du système.', 'اختيار الخادم لا يحجزه. نتحقق من السعر والتوفر مجددًا قبل الطلب. يعتمد وقت التسليم على تجهيز العتاد وتثبيت نظام التشغيل.'],
            'regular' => ['سرورهای اختصاصی استاندارد', 'Standard dedicated servers', 'Standart fiziksel sunucular', 'Стандартные выделенные серверы', 'Standart fiziki serverlər', 'Serveurs dédiés standard', 'الخوادم المخصصة العادية'],
        ]);
    }
}
