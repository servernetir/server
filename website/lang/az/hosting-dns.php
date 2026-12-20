<?php

return [
    'title' => 'Domenin qoşulması',
    'loading' => 'Yoxlanılır…',
    'loading_note' => 'Domenin ad serverləri hostinqin ad serverləri ilə müqayisə olunur.',
    'current' => 'Cari ad serverləri',
    'expected' => 'Bu hostinqin ad serverləri',
    'checked' => 'Son yoxlama',
    'recheck' => 'Yenidən yoxla',
    'whois' => 'Domenin Whois məlumatları',
    'preserved_note' => 'Domenin cari qeydləri və DNS xidməti saxlanılıb. Saytı köçürmək üçün mövcud parametrləri yoxlayın və yalnız sayt üçün lazım olan qeydləri dəyişin. Poçt və digər xidmətlərin qeydlərini saxlayın. Ad serverləri uyğun olsa da, saytın yeni hostinqə yönəldiyini ayrıca yoxlayın.',
    'preserved_web_ip' => 'Saytınız üçün yeni hostinqin açıq IP ünvanı',
    'states' => [
        'correct' => 'Ad serverləri düzgün qurulub',
        'mismatch' => 'Ad serverləri bu hostinqin serverlərindən fərqlənir',
        'missing' => 'Açıq DNS ad serverləri tapılmadı',
        'unknown' => 'Hazırda yoxlama mümkün deyil',
        'unconfigured' => 'Hostinq parametrlərini dəstək komandası yoxlamalıdır',
        'managed' => 'Subdomeni ServerNet idarə edir',
    ],
    'notes' => [
        'correct' => 'Açıq ad serverləri bu hostinqə uyğundur. Saytın əlçatanlığını və SSL-i ayrıca yoxlayın.',
        'mismatch' => 'Birbaşa qoşulmaq üçün aşağıdakı ad serverlərini domen qeydiyyatçınızda göstərin. Cloudflare və ya başqa DNS provayderindən istifadə edirsinizsə, onun qeydlərini hostinqə yönəldin. Ad serverlərinin fərqli olması həmişə nasazlıq demək deyil. Dəyişikliklər 48 saata qədər çəkə bilər.',
        'missing' => 'Domenin adını və qeydiyyatını yoxlayın, sonra aşağıdakı ad serverlərini qeydiyyatçıda göstərin. DNS dəyişiklikləri 48 saata qədər çəkə bilər.',
        'unknown' => 'Sorğuya etibarlı cavab alınmadı. Parametrlər düzgün ola bilər. Daha sonra yenidən yoxlayın.',
        'unconfigured' => 'Bu hostinqin ad serverləri tam qurulmayıb. Dəstəyə müraciət edin. Başqa hostinqin ad serverlərindən istifadə etməyin.',
        'managed' => 'Bu subdomenin DNS xidmətini ServerNet idarə edir. Əsas domenin ad serverlərini dəyişmək lazım deyil.',
    ],
];
