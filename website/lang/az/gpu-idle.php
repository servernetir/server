<?php

return [
    'admission' => 'İlk işə salınma üçün 24 saatlıq mövcud kredit tələb olunur; ödəniş xidmət hazır olduqda başlayır. Yenidən işə salmaq üçün bir saatlıq kredit kifayətdir.',
    'hourly_policy' => 'Saatlıq GPU tam dayandırıldıqda onun yerli faylları silinir. Dayandırma təsdiqlənəndən sonra 7 gün (168 saat) ərzində yalnız xidmət profili saxlanılır. GPU uğurla yenidən işə salındıqda geri sayım ləğv olunur, növbəti dayandırmada isə yenidən başlayır. GPU yenidən işə salınmazsa, müddət bitəndən və yekun təsdiqdən sonra profil avtomatik silinir.',
    'credit_out_subject' => 'GPU balansı bitib — :service',
    'credit_out_body' => '«:service» GPU xidmətinizin balansı bitib və söndürülmə təsdiqlənib. Davam etmək üçün cüzdanınızı artırın. Təsdiqlənmiş saxlanma son tarixi xidmət səhifəsində göstərilir.',
    'title' => 'GPU xidmətinin saxlanma müddəti',
    'policy' => 'Saatlıq GPU tam dayandırıldıqda yerli fayllar həmin anda silinir. Təsdiqlənmiş dayandırmadan sonrakı 7 günlük (168 saatlıq) müddət yalnız xidmət profilini saxlayır, məlumatları və ya ehtiyat nüsxəni deyil. Yenidən işə salınmasa, müddət bitdikdən və son təsdiqdən sonra profil avtomatik silinir. Uğurlu işəsalma əvvəlki sayğacı ləğv edir; növbəti dayandırmada yenisi başlayır. GPU-nun icra haqqı yalnız işləyərkən hesablanır. Vacib faylları dayandırmadan əvvəl müstəqil yaddaşda saxlayın.',
    'preview_policy' => '7 günlük söndürülmüş xidmətin saxlanma qaydası hazırlanır. Bu qayda üzrə avtomatik silinmə hələ aktiv deyil.',
    'running' => 'Xidmət işləyir; söndürülmə sayğacı ləğv edilib.',
    'checking' => 'Söndürülmə və saxlanma müddəti yoxlanılır; etibarlı təsdiq olmadan avtomatik silinmə aparılmır.',
    'countdown' => 'Saxlanma müddətinin bitməsinə qalan vaxt',
    'preview' => 'Təklif olunan müddətə qalan vaxt (avtomatik silinmə deaktivdir)',
    'due' => 'Saxlanma müddəti bitib; xidmətin son yoxlaması gözlənilir.',
    'remaining' => ':days gün və :clock',
    'delete_at' => 'Saxlanma müddətinin sonu:',
    'confirm_off' => 'Xidmət dayandırılsın? Tam dayandırıldıqda yerli fayllar silinir. Əvvəlcə onları müstəqil yaddaşda saxlayın. Təsdiqlənmiş dayandırmadan sonra yalnız profil 7 gün saxlanılır; yenidən işə salınmasa, müddət bitdikdən və son təsdiqdən sonra avtomatik silinir.',
    'email_subject' => 'GPU xidmətinizin saxlanma son tarixi — :service',
    'email_body' => '«:service» GPU xidmətiniz dayandırılıb. Tam dayandırmada yerli fayllar silinir; bu saxlama müddəti yalnız profil üçündür və :deadline tarixinədək davam edir. Xidməti saxlamaq üçün həmin vaxtdan əvvəl paneldə yenidən işə salın. Sönülü qalarsa, müddət bitdikdən və son təsdiqdən sonra profil avtomatik silinir. GPU-nun icra haqqı yalnız işləyərkən hesablanır. Panel: https://console.servernet.cloud',
    'terminated' => 'Təsdiqlənmiş 7 günlük söndürülmə müddəti bitdikdən sonra GPU xidməti dayandırıldı.',
];
