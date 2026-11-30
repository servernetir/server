<?php

return [
    'admission' => 'İlk işə salınma üçün 24 saatlıq mövcud kredit tələb olunur; ödəniş xidmət hazır olduqda başlayır. Yenidən işə salmaq üçün bir saatlıq kredit kifayətdir.',
    'hourly_policy' => 'Saatlıq GPU xidmətləri təsdiqlənmiş söndürülmədən sonra 7 gün saxlanılır. Yenidən işə salınma əvvəlki sayğacı ləğv edir. Müddət bitdikdə xidmətin söndürülmüş olduğu təsdiqlənərsə, xidmət və məlumatlar silinir.',
    'credit_out_subject' => 'GPU balansı bitib — :service',
    'credit_out_body' => '«:service» GPU xidmətinizin balansı bitib və söndürülmə təsdiqlənib. Davam etmək üçün cüzdanınızı artırın. Təsdiqlənmiş saxlanma son tarixi xidmət səhifəsində göstərilir.',
    'title' => 'GPU xidmətinin saxlanma müddəti',
    'policy' => 'Söndürülmə təsdiqləndikdən sonra xidmət profili 7 gün (168 saat) saxlanılır. Son tarixdən əvvəl uğurla işə salınmasa, xidmət avtomatik silinəcək və qalan məlumatlar həmişəlik itə bilər. Hər uğurlu işə salınma əvvəlki sayğacı ləğv edir. Saatlıq haqq yalnız xidmət işləyəndə tutulur. Profilin saxlanması məlumatların və ya ehtiyat nüsxənin qorunmasına zəmanət vermir; vacib məlumatları yedəkləyin.',
    'preview_policy' => '7 günlük söndürülmüş xidmətin saxlanma qaydası hazırlanır. Bu qayda üzrə avtomatik silinmə hələ aktiv deyil.',
    'running' => 'Xidmət işləyir; söndürülmə sayğacı ləğv edilib.',
    'checking' => 'Söndürülmə və saxlanma müddəti yoxlanılır; etibarlı təsdiq olmadan avtomatik silinmə aparılmır.',
    'countdown' => 'Saxlanma müddətinin bitməsinə qalan vaxt',
    'preview' => 'Təklif olunan müddətə qalan vaxt (avtomatik silinmə deaktivdir)',
    'due' => 'Saxlanma müddəti bitib; xidmətin son yoxlaması gözlənilir.',
    'remaining' => ':days gün və :clock',
    'delete_at' => 'Saxlanma müddətinin sonu:',
    'confirm_off' => 'Xidmət söndürülsün? Söndürülmə təsdiqləndikdən sonra onu yenidən işə salmaq üçün 7 gününüz var. Müddət bitdikdən sonra xidmət və məlumatlar həmişəlik silinə bilər.',
    'email_subject' => 'GPU xidmətinizin saxlanma son tarixi — :service',
    'email_body' => '«:service» GPU xidmətiniz söndürülüb. Bu müddətin son tarixi :deadline. Xidməti saxlamaq üçün bu vaxtdan əvvəl idarəetmə panelində onu işə salın və vacib məlumatları yedəkləyin. Müddət bitdikdə xidmət söndürülmüş qalarsa və son yoxlama bunu təsdiqləyərsə, xidmət və məlumatlar avtomatik silinəcək. GPU haqqı yalnız işlədikdə hesablanır. ' . "\n" . 'İdarəetmə paneli: https://console.servernet.cloud',
    'terminated' => 'Təsdiqlənmiş 7 günlük söndürülmə müddəti bitdikdən sonra GPU xidməti dayandırıldı.',
];
