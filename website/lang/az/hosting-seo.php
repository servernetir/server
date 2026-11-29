<?php

return [
    'windows' => [
        'title' => 'Windows hostinq | ASP.NET, MSSQL və Plesk',
        'description' => 'ASP.NET və MSSQL üçün Plesk ilə Windows hostinq planlarını müqayisə edin. Sifarişdən əvvəl verilənlər bazası kvotalarını, saxlama həcmini və tətbiqin yerləşdirilməsi tələblərini yoxlayın.',
        'guide_title' => 'ASP.NET hostinqi, yoxsa Windows VPS?',
        'guide_intro' => 'IIS tətbiqinizin və MSSQL-in tələblərini hostinq planına uyğunlaşdırın. Paylaşılan hostinq əməliyyat sisteminin tam idarə edilməsini və ya RDP masaüstünü təmin etmir.',
        'checks' => [
            '.NET versiyasını və yerləşdirmə rejimini müəyyən edin: framework-dən asılı və ya müstəqil. Sifarişdən əvvəl icra mühitinin uyğunluğunu və tələb olunan IIS parametrlərini yoxlayın.',
            'Verilənlər bazalarının sayını, saxlama limitini və qoşulma tələblərini planla müqayisə edin. SSMS ilə qoşulmaq Windows administrator girişi vermir.',
            'Sistem proqramı, Docker, davamlı xidmətlər və ya port nəzarəti üçün VPS planlarını və sifariş zamanı mövcud əməliyyat sistemlərini müqayisə edin.',
        ],
        'related_label' => 'Hostinq seçimlərini müqayisə edin',
        'other' => 'PHP və WordPress üçün Linux hostinq',
        'other_slug' => 'linux',
        'vps' => 'Saatlıq VPS qiymətlərini müqayisə edin',
        'contact' => 'Tətbiqin uyğunluğunu dəstək ilə yoxlayın',
    ],
    'linux' => [
        'title' => 'Linux hostinq | PHP və WordPress planları',
        'description' => 'PHP və WordPress üçün Linux hostinq planlarını müqayisə edin. Sifarişdən əvvəl hər planın saxlama həcmini, verilənlər bazası limitlərini və idarəetmə paneli şərtlərini yoxlayın.',
        'guide_title' => 'PHP, WordPress və verilənlər bazaları üçün Linux hostinqin seçilməsi',
        'guide_intro' => 'Kompüterinizin əməliyyat sistemi ehtiyacınız olan hostinqi müəyyən etmir. Tətbiq dilini, verilənlər bazasını, resurs istifadəsini və yerləşdirmə girişini planla müqayisə edin.',
        'checks' => [
            'Mövzunuz, CMS və ya framework üçün tələb edilən PHP versiyasını və əlavələrini yoxlayın. Təkcə idarəetmə panelinin adı proqram uyğunluğunu təsdiqləmir.',
            'Fayl saxlama, verilənlər bazası və e-poçt kvotalarını, həmçinin resurs limitlərini tətbiqin faktiki istifadəsi ilə müqayisə edin. Müstəqil bərpa planını saxlayın.',
            'IIS və ya MSSQL asılılıqları üçün Windows hostinqi müqayisə edin. Sistem proqramı və xidmətə tam nəzarət üçün VPS-i qiymətləndirin.',
        ],
        'related_label' => 'Hostinq seçimlərini müqayisə edin',
        'other' => 'ASP.NET və MSSQL üçün Windows hostinq',
        'other_slug' => 'windows',
        'vps' => 'Saatlıq VPS qiymətlərini müqayisə edin',
        'contact' => 'Plan seçmək üçün kömək alın',
    ],
];
