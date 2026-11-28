<?php

return [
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
];
