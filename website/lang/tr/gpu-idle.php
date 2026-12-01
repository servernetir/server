<?php

return [
    'admission' => 'İlk başlatma için 24 saatlik kullanılabilir kredi gerekir; ücretlendirme hazır olduğunda başlar. Yeniden başlatma için bir saatlik kredi yeterlidir.',
    'hourly_policy' => 'Saatlik GPU tamamen durdurulduğunda yerel dosyalar silinir. Doğrulanan durdurmadan sonra yalnızca hizmet profili 7 gün (168 saat) saklanır. Başarılı yeniden başlatma sayacı iptal eder; sonraki durdurmada yeni sayaç başlar. Yeniden başlatılmazsa süre sonunda ve son doğrulama sonrasında profil otomatik silinir.',
    'credit_out_subject' => 'GPU bakiyesi tükendi — :service',
    'credit_out_body' => '“:service” GPU hizmetinizin bakiyesi tükendi ve kapatma doğrulandı. Devam etmek için cüzdanınıza bakiye yükleyin. Doğrulanmış saklama son tarihi hizmet sayfasında gösterilir.',
    'title' => 'GPU saklama süresi',
    'policy' => 'Saatlik GPU tamamen durdurulduğunda yerel dosyalar o anda silinir. Doğrulanan durdurmadan sonraki 7 günlük (168 saatlik) süre yalnızca hizmet profilini saklar; verilerinizi veya bir yedeği saklamaz. Yeniden başlatılmazsa süre sonunda ve son doğrulama sonrasında profil otomatik silinir. Başarılı yeniden başlatma eski sayacı iptal eder; sonraki durdurmada yeni sayaç başlar. GPU çalışma ücreti yalnızca çalışırken hesaplanır. Durdurmadan önce önemli dosyaları bağımsız depolamaya kaydedin.',
    'preview_policy' => '7 günlük kapalı kalma politikası hazırlanıyor. Bu politika kapsamında otomatik silme henüz etkin değil.',
    'running' => 'Hizmet çalışıyor; kapalı kalma sayacı iptal edildi.',
    'checking' => 'Kapatma ve saklama süresi doğrulanıyor; geçerli doğrulama olmadan otomatik silme yapılmaz.',
    'countdown' => 'Saklama süresinde kalan zaman',
    'preview' => 'Önerilen saklama süresinde kalan zaman (otomatik silme kapalı)',
    'due' => 'Saklama süresi doldu; hizmetin son durum kontrolü bekleniyor.',
    'remaining' => ':days gün ve :clock',
    'delete_at' => 'Saklama son tarihi:',
    'confirm_off' => 'Hizmet durdurulsun mu? Tamamen durdurulduğunda yerel dosyalar silinir. Önce dosyaları bağımsız depolamaya kaydedin. Doğrulanan durdurmadan sonra yalnızca profil 7 gün saklanır; yeniden başlatılmazsa süre sonunda ve son doğrulamada otomatik silinir.',
    'email_subject' => 'GPU hizmetinizin saklama son tarihi — :service',
    'email_body' => '«:service» GPU hizmetiniz durduruldu. Tam durdurmada yerel dosyalar silinir; bu saklama süresi yalnızca profil içindir ve :deadline tarihinde sona erer. Hizmeti korumak için bu tarihten önce panelden yeniden başlatın. Kapalı kalırsa süre sonunda ve son doğrulama sonrasında profil otomatik silinir. GPU çalışma ücreti yalnızca çalışırken hesaplanır. Panel: https://console.servernet.cloud',
    'terminated' => 'GPU hizmeti doğrulanmış 7 günlük kapalı kalma süresinin sonunda sonlandırıldı.',
];
