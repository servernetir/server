<?php

return [
    'ai' => [
        'title' => 'Süni intellekt API-si, saatlıq GPU, yoxsa n8n: layihənizə hansı uyğundur?',
        'intro' => 'Əvvəlcə sizə lazım olan nəticəni müəyyənləşdirin: hazır modeldən cavab almaq, öz kodunuzu və modelinizi GPU-da işlətmək, yoxsa bir neçə xidməti iş axınında birləşdirmək. Hər seçimin istismar xərcləri və texniki xidmət öhdəlikləri fərqlidir.',
        'cards' => [
            [
                'title' => 'Tətbiqiniz üçün hazır model API-si',
                'text' => 'Söhbət, xülasə və ya semantik axtarış üçün həmin əməliyyata uyğun hazır modeli seçin. Ödəniş vahidini, giriş limitlərini və istifadə kalkulyatorunu yoxlayın. İstifadəyə hazır model hər əməliyyatı dəstəkləməyə bilər.',
                'route' => 'ai.models',
                'link' => 'Modelləri müqayisə edin və istifadəni hesablayın (EN)',
            ],
            [
                'title' => 'Öz kodunuz və modeliniz üçün GPU',
                'text' => 'PyTorch, fərdi model çəkiləri və ya GPU ilə məlumat emalı üçün uyğun tətbiqi yoxlayın. Kifayət qədər video yaddaşı (VRAM) seçin, faylları müvəqqəti saxlancdan kənarda saxlayın və işi necə başladıb davam etdirəcəyinizi planlaşdırın.',
                'route' => 'gpu',
                'link' => 'Saatlıq GPU icarəsini müqayisə edin',
            ],
            [
                'title' => 'Biznes iş axınlarını birləşdirmək üçün n8n',
                'text' => 'n8n formaları, CRM-i və süni intellekt xidmətini bir iş axınında birləşdirə bilər. Hostinq və xarici API istifadəsi ayrıca ödənilir. Xidmət açarlarını autentifikasiya məlumatlarında saxlayın; onları iş axınının ixrac faylında paylaşmayın.',
                'route' => 'cloud.location',
                'parameters' => ['location' => 'n8n'],
                'link' => 'n8n hostinqinə baxın',
            ],
        ],
        'checks' => [
            'Balansı artırmazdan əvvəl əməliyyatı və modelin əlçatanlığını yoxlayın. Açarın həmin əməliyyat üçün icazəsi olmalıdır.',
            'Qısa sorğu və kiçik çıxış limiti ilə başlayın. Sorğu identifikatorunu və faktiki tutulmuş məbləği istifadə tarixçəsində yoxlayın.',
            'Hər yeni məntiqi sorğu üçün ayrıca Idempotency-Key yaradın. Eyni sorğunu təkrar göndərdikdə açarı və sorğu gövdəsini dəyişməyin.',
        ],
    ],
    'n8n' => [
        'title' => 'İlk n8n vebhukunuzu real iş axınlarını qoşmazdan əvvəl yoxlayın',
        'intro' => 'HTTPS ünvanını aldıqdan sonra əvvəlcədən müəyyən olunmuş cavabı qaytaran sınaq iş axını yaradın. İlk yoxlamada mesaj göndərməyin, ödəniş etməyin və müştəri məlumatlarını dəyişməyin.',
        'cards' => [
            [
                'title' => 'Sınaq URL-i ilə işçi URL-i fərqləndirin',
                'text' => 'Sınaq URL-inə sorğu göndərməzdən əvvəl Listen for test event seçin. İşçi URL üçün iş axını dərc edilmiş və ya aktiv olmalıdır. Dəqiq HTTP metodunu və yolu Webhook düyünündən köçürün.',
                'fragment' => '#n8n-faq',
                'link' => 'n8n giriş və xidmət şərtlərinə baxın',
            ],
            [
                'title' => 'Cavabı və icra qeydini birgə yoxlayın',
                'text' => 'Sınaq üçün uydurma məlumat göndərin, gözlənilən cavabı yoxlayın və həmin icranı Executions bölməsində tapın. 404 xətası yanlış yolu, HTTP metodunu və ya URL rejimini göstərə bilər. HTTPS sertifikatını da yoxlayın.',
                'route' => 'blog',
                'parameters' => ['slug' => 'n8n-backup-migration-guide'],
                'link' => 'İcra və köçürmə bələdçisini oxuyun (EN)',
            ],
            [
                'title' => 'Vacib iş axınlarına keçməzdən əvvəl bərpanı sınaqdan keçirin',
                'text' => 'Ehtiyat nüsxə planına verilənlər bazasını, iş axınlarını, giriş məlumatlarını və şifrələmə açarını daxil edin. Ayrı yerdə nüsxə saxlayın və bərpanı yoxlayın. Təkcə iş axınının JSON ixracı tam ehtiyat nüsxə deyil.',
                'route' => 'blog',
                'parameters' => ['slug' => 'n8n-backup-migration-guide'],
                'link' => 'n8n ehtiyat nüsxə yoxlama siyahısını oxuyun (EN)',
            ],
        ],
        'checks' => [
            'Həssas əməliyyatlar üçün açıq vebhuklarda uyğun autentifikasiya qurun. Uzun URL giriş nəzarətini əvəz etmir.',
            'Süni intellekt API-sinin istifadəsi də daxil olmaqla, qoşulan xidmətlərin limitləri və ödənişləri hostinq qiymətindən ayrıdır.',
            'İş axınlarının hazırlanması və idarə olunan müntəzəm ehtiyat nüsxələri baza paketində vəd edilmir. Sifarişdən əvvəl dəstəyin əhatə dairəsini yoxlayın.',
        ],
    ],
    'curl_note' => 'Bu nümunəni işlətdikdə ödəniş hesablanır. Açarı mühit dəyişənində saxlayın. Hər məntiqi sorğu üçün identifikatoru bir dəfə yaradın və həmin sorğunu təkrarlayanda dəyişməyin.',
];
