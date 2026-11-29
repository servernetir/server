<?php
return [
    'title' => 'Günlük kurtarma noktaları', 'back' => 'Sunucu yönetimine dön',
    'description' => 'En fazla yedi başarılı günlük disk kurtarma noktası saklanır. Geçmiş etkinleştirme anından başlar; önceki günler yeniden oluşturulamaz.',
    'warning' => 'Bu noktalar sunucuyla aynı depolamadadır ve bağımsız yedek değildir. Canlı disk görüntüsü yalnızca ani kesinti sonrası kurtarmaya uygun olabilir; konuk koordinasyonu olmadan veritabanı tutarlılığı garanti edilmez.',
    'choose' => 'Kurtarma tarihi (UTC)',
    'stop_first' => 'Önce yönetim sayfasından sunucuyu kapatın. Kurtarma, altyapı kapalı olduğunu doğruladıktan sonra kabul edilir. Tamamlandığında sunucuyu kendiniz başlatın.',
    'acknowledge' => 'Tüm disklerin seçilen zamana döneceğini ve sonraki değişikliklerin kaybolacağını anlıyorum. Önceki parolalar ve uygulama ayarları da geri dönebilir.',
    'confirm' => 'Verilerin değiştirilmesini onaylamak için RESTORE yazın', 'restore' => 'Seçilen noktayı geri yükle',
    'submitted' => 'Kurtarma isteği kaydedildi. Tamamlanması aşağıda doğrulanmalıdır.',
    'not_submitted' => 'Kurtarma doğrulanmadı. Aşağıdaki durumu kontrol edin; belirsiz bir isteği tekrarlamayın. Çözümlenmezse destekle görüşün.',
    'unavailable' => 'Kurtarma noktaları şu anda doğrulanamıyor.', 'empty' => 'Henüz tamamlanmış günlük kurtarma noktası yok.',
    'state_dispatching' => 'Kurtarma kabulü kaydedildi. Onay bekleniyor; güç ve yeni kurtarma işlemleri engelleniyor.',
    'state_processing' => 'Kurtarma sürüyor. Bu sayfa görevi 15 saniyede bir kontrol eder.',
    'state_uncertain' => 'İşlem sonucu bilinmiyor. Destek uzlaştırana kadar güç ve yeni kurtarma işlemleri engelleniyor.',
    'state_done' => 'Altyapı disk kurtarmanın başarılı olduğunu doğruladı. Sunucu kapalıdır; yönetim sayfasından başlatabilirsiniz.',
    'state_failed' => 'Altyapı başarılı kurtarmayı doğrulamadı. Geri yüklenen verilere güvenmeden önce destekle görüşün.',
];
