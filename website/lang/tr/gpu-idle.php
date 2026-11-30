<?php

return [
    'admission' => 'İlk başlatma için 24 saatlik kullanılabilir kredi gerekir; ücretlendirme hazır olduğunda başlar. Yeniden başlatma için bir saatlik kredi yeterlidir.',
    'hourly_policy' => 'Saatlik GPU hizmetleri için doğrulanmış kapatma sonrası saklama süresi 7 gündür. Yeniden başlatma önceki sayacı iptal eder. Süre sonunda kapalı olduğu doğrulanırsa hizmet ve verileri silinir.',
    'credit_out_subject' => 'GPU bakiyesi tükendi — :service',
    'credit_out_body' => '“:service” GPU hizmetinizin bakiyesi tükendi ve kapatma doğrulandı. Devam etmek için cüzdanınıza bakiye yükleyin. Doğrulanmış saklama son tarihi hizmet sayfasında gösterilir.',
    'title' => 'GPU saklama süresi',
    'policy' => 'Kapatma doğrulandıktan sonra hizmet profili 7 gün (168 saat) tutulur. Son tarihten önce başarıyla başlatılmazsa hizmet otomatik olarak silinir ve kalan veriler kalıcı olarak kaybolabilir. Her başarılı başlatma önceki sayacı iptal eder. Saatlik ücret yalnızca çalışırken alınır. Profilin saklanması veri saklama veya yedekleme garantisi değildir; önemli verilerinizi yedekleyin.',
    'preview_policy' => '7 günlük kapalı kalma politikası hazırlanıyor. Bu politika kapsamında otomatik silme henüz etkin değil.',
    'running' => 'Hizmet çalışıyor; kapalı kalma sayacı iptal edildi.',
    'checking' => 'Kapatma ve saklama süresi doğrulanıyor; geçerli doğrulama olmadan otomatik silme yapılmaz.',
    'countdown' => 'Saklama süresinde kalan zaman',
    'preview' => 'Önerilen saklama süresinde kalan zaman (otomatik silme kapalı)',
    'due' => 'Saklama süresi doldu; hizmetin son durum kontrolü bekleniyor.',
    'remaining' => ':days gün ve :clock',
    'delete_at' => 'Saklama son tarihi:',
    'confirm_off' => 'Hizmet kapatılsın mı? Kapatma doğrulandıktan sonra yeniden başlatmak için 7 gününüz var. Süre dolunca hizmet ve verileri kalıcı olarak silinebilir.',
    'email_subject' => 'GPU hizmetinizin saklama son tarihi — :service',
    'email_body' => '“:service” GPU hizmetiniz kapalı. Bu kapalı kalma döneminin son tarihi :deadline. Hizmeti korumak için bu zamandan önce kontrol panelinden başlatın ve önemli verileri yedekleyin. Süre dolduğunda hizmet hâlâ kapalıysa ve son kontroller durumu doğrularsa hizmet ve verileri otomatik olarak silinir. GPU kullanımı yalnızca çalışırken ücretlendirilir. ' . "\n" . 'Kontrol paneli: https://console.servernet.cloud',
    'terminated' => 'GPU hizmeti doğrulanmış 7 günlük kapalı kalma süresinin sonunda sonlandırıldı.',
];
