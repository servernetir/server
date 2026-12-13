<?php

return [
    'ai' => [
        'title' => 'Süni intellekt API-si, saatlıq GPU, yoxsa n8n: layihənizə hansı uyğundur?',
        'intro' => 'Əvvəlcə sizə lazım olan nəticəni müəyyənləşdirin: yerləşdirilmiş modeldən cavab almaq, öz kodunuzu və modelinizi GPU-da işlətmək, yaxud bir neçə xidməti birləşdirən iş axını qurmaq. Hər seçimin istismar xərcləri və texniki xidmət öhdəlikləri fərqlidir.',
        'cards' => [
            ['title' => 'Tətbiqiniz üçün hazır modellərin API-si', 'text' => 'Söhbət, xülasə hazırlama və ya semantik axtarış üçün həmin əməliyyatı dəstəkləyən hazır modeli seçin. Onun hesablaşma vahidini, giriş məlumatlarının limitlərini və istifadə kalkulyatorunu yoxlayın. Mövcud model bütün əməliyyatları mütləq dəstəkləmir.', 'route' => 'ai.models', 'link' => 'Modelləri müqayisə edin və istifadəni hesablayın'],
            ['title' => 'Öz kodunuz və modeliniz üçün GPU', 'text' => 'PyTorch, modelin xüsusi çəkiləri və ya GPU ilə məlumat emalı üçün uyğun GPU tətbiqini nəzərdən keçirin. Uyğun VRAM həcmini seçin, faylları müvəqqəti yaddaşdan kənarda saxlayın və iş yükünü necə başladıb davam etdirəcəyinizi planlaşdırın.', 'route' => 'gpu', 'link' => 'Saatlıq GPU icarəsini müqayisə edin'],
            ['title' => 'Biznes iş axınını birləşdirmək üçün n8n', 'text' => 'n8n formaları, CRM-i və süni intellekt xidmətini vahid iş axınında birləşdirə bilər. Hostinq və xarici API istifadəsi ayrı-ayrı xərclərdir. Xidmət açarlarını iş axını ixracında paylaşmaq əvəzinə giriş məlumatlarının saxlandığı bölmədə saxlayın.', 'route' => 'cloud.location', 'parameters' => ['location' => 'n8n'], 'link' => 'n8n hostinqinə baxın'],
        ],
        'checks' => ['Balansı artırmazdan əvvəl əməliyyatı və mövcud modeli yoxlayın; açarın həmin əməliyyat üçün icazəsi olmalıdır.', 'İlk sorğunu qısa saxlayın və kiçik çıxış limiti təyin edin. İstifadə tarixçəsində onun sorğu identifikatorunu və faktiki tutulmuş məbləği yoxlayın.', 'Hər məntiqi sorğu üçün yeni Idempotency-Key yaradın. Eyni sorğunu yenidən göndərərkən əvvəlki açarı və sorğunun gövdəsini dəyişməyin.'],
    ],
    'gpu' => [
        'title' => 'GPU ilə işə başlamaq: tətbiqi seçin və nəticələrinizi saxlayın',
        'intro' => 'Videokartı seçməzdən əvvəl iş yükünü müəyyənləşdirin. Saatlıq GPU hazır tətbiq mühiti təqdim edir; sifarişdən əvvəl yaddaş tələblərini və giriş üsulunu yoxlayın.',
        'cards' => [
            ['title' => 'ComfyUI ilə təsvirlərin emal iş axınları', 'text' => 'Modelinizin və iş axınınızın hazır tətbiqlə uyğunluğunu yoxlayın. Digər distributivlərin plaginləri və interfeysləri avtomatik daxil edilmir. Kiçik nəticə ilə başlayın və onu saxlayın.', 'route' => 'blog', 'parameters' => ['slug' => 'comfyui-hourly-gpu-guide'], 'link' => 'ComfyUI ilə işə başlama təlimatını oxuyun'],
            ['title' => 'Jupyter ilə Python və PyTorch', 'text' => 'Təhlil və ya modellərlə iş üçün kodunuzu və asılılıqları hazırlayın. Uzunmüddətli işdən əvvəl CUDA-nın aşkarlanmasını, diskdə boş sahəni və aralıq saxlama nöqtələrini mühitdən kənarda saxlamaq imkanını yoxlayın.', 'route' => 'blog', 'parameters' => ['slug' => 'jupyter-hourly-gpu-guide'], 'link' => 'Jupyter və aralıq saxlama nöqtələri üzrə təlimatı oxuyun'],
            ['title' => 'Yalnız hazır yerləşdirilmiş modeldən cavab lazımdır?', 'text' => 'Tətbiqinizə hazır model lazımdırsa, süni intellekt API-si variantlarını müqayisə edin. API çağırışları üçün modelin istifadə vahidini yoxlayın; GPU üçün mühitin işləmə müddətini və işin texniki xidmətini də nəzərə alın.', 'route' => 'ai.home', 'link' => 'Süni intellekt API-sinə baxın'],
        ],
        'checks' => ['Şəxsi kabinetinizdə ilkin krediti, göstərilən tarifi, seçilmiş tətbiqi və hazırlıq vəziyyətini yoxlayın.', 'Bu xidmət ənənəvi VPS root parolu və ya açıq SSH girişini təmin etmir. İnteqrasiya planlamazdan əvvəl tətbiqin HTTPS yolunu və limitlərini təsdiqləyin.', 'Faylları xarici yaddaşda saxlayın. İstifadəni bitirmək üçün xidməti şəxsi kabinetdə dayandırın və ya ləğv edin, sonra yekun vəziyyəti təsdiqləyin.'],
    ],
    'python' => [
        'title' => 'Django və ya Flask kodundan işlək veb tətbiqinə',
        'intro' => 'Python hostinqi seçməzdən əvvəl tətbiqiniz üçün vacib olan icra mühitini, verilənlər bazasını və fon proseslərini müəyyənləşdirin. Kiçik, asan yoxlanılan tətbiq yerləşdirmə problemlərini tətbiq xətalarından ayırmağa kömək edir.',
        'cards' => [
            ['title' => 'WSGI tətbiqini addım-addım yerləşdirin', 'text' => 'Virtual mühit, asılılıqlar və tətbiqin giriş nöqtəsi bir-birinə uyğun olmalıdır. Sadə işlək vəziyyət yoxlama ünvanı və buraxılış yoxlama siyahısı üçün Django və Flask təlimatına baxın.', 'route' => 'blog', 'parameters' => ['slug' => 'python-hosting-django-flask-deployment'], 'link' => 'Django və Flask yerləşdirmə təlimatını oxuyun'],
            ['title' => 'Faktiki tələblərinizə uyğun tarif seçin', 'text' => 'Tətbiqlərin sayını, RAM həcmini, fayl yaddaşını və MySQL/MariaDB verilənlər bazasına dair tələbləri müqayisə edin. Təkcə fayl uzantısı və ya freymvorkun adı lazım olan resursları müəyyən etmir.', 'fragment' => '#pricing', 'link' => 'Python hostinq tariflərini müqayisə edin'],
            ['title' => 'Fon prosesləri və WebSockets üçün VPS-i nəzərdən keçirin', 'text' => 'Davamlı işləyən Celery prosesləri, WebSockets, SSE və əməliyyat sisteminə tam nəzarət üçün uyğun icra mühiti lazımdır. VPS-i paylaşılan hostinqlə müqayisə edərkən həmin mühitin idarə olunması məsuliyyətini də nəzərə alın.', 'route' => 'vps.hourly', 'link' => 'Saatlıq VPS variantlarına baxın'],
        ],
        'checks' => ['Buraxılışdan əvvəl DEBUG rejimini söndürün. Məxfi məlumatları repozitoriyadan və açıq qovluqlardan kənarda saxlayın.', 'HTTPS-i, statik resursları, verilənlər bazasına girişi və işlək vəziyyət yoxlama ünvanını ayrı-ayrılıqda yoxlayın. Ana səhifənin işləməsi bunların hamısının işləməsini təsdiqləmir.', '500 xətası baş verdikdə, vaxtı, sorğunun yolunu və məxfi məlumatlardan təmizlənmiş xəta mesajını dəstək xidmətinə bildirin. Parolları və mühit fayllarını göndərməyin.'],
    ],
    'n8n' => [
        'title' => 'İlk n8n webhook-unuz: real işləri qoşmazdan əvvəl onu yoxlayın',
        'intro' => 'HTTPS ünvanını əldə etdikdən sonra sabit cavab qaytaran sınaq iş axını qurun. Bu ilkin yoxlamada real mesajlar göndərməyin, ödəniş etməyin və müştəri məlumatlarını dəyişməyin.',
        'cards' => [
            ['title' => 'Sınaq və istehsal URL-lərini ayırın', 'text' => 'Qovşağın sınaq sorğusunu gözləməsi üçün əvvəlcə «Listen for test event» seçin, sonra sınaq URL-inə sorğu göndərin. İstehsal URL-i üçün iş axını yayımlanmış və ya aktiv olmalıdır. HTTP metodunu və yolu Webhook qovşağından olduğu kimi köçürün.', 'fragment' => '#n8n-faq', 'link' => 'n8n girişi və xidmət şərtlərini nəzərdən keçirin'],
            ['title' => 'Cavabı və icranı birlikdə yoxlayın', 'text' => 'Sınaq məlumatı göndərin və gözlənilən sabit cavabı aldığınızı yoxlayın. İcra tarixçəsi olan «Executions» bölməsində məhz həmin sorğuya uyğun icranı tapın. 404 xətası alırsınızsa, yolu, HTTP metodunu və URL-in sınaq, yoxsa istehsal üçün olduğunu yoxlayın. HTTPS sertifikatını da yoxlayın.', 'route' => 'blog', 'parameters' => ['slug' => 'n8n-backup-migration-guide'], 'link' => 'İcra və köçürmə təlimatını oxuyun'],
            ['title' => 'Vacib iş axınlarından əvvəl bərpanı sınaqdan keçirin', 'text' => 'Verilənlər bazasını, iş axınlarını, giriş məlumatlarını və şifrələmə açarını ehtiyat nüsxə planına daxil edin. Xarici nüsxə saxlayın və bərpanı sınaqdan keçirin. İş axınının təkcə JSON ixracı tam ehtiyat nüsxə deyil.', 'route' => 'blog', 'parameters' => ['slug' => 'n8n-backup-migration-guide'], 'link' => 'n8n ehtiyat nüsxə yoxlama siyahısını oxuyun'],
        ],
        'checks' => ['Həssas açıq webhook-lar üçün uyğun autentifikasiya qurun. Uzun URL girişə nəzarət siyasətini əvəz etmir.', 'Qoşulmuş xidmətlərin limitləri və xərcləri, o cümlədən süni intellekt API istifadəsi hostinq qiymətindən ayrıdır.', 'İş axınlarının hazırlanması və idarə olunan dövri ehtiyat nüsxələr əsas paketdə vəd edilmir. Sifarişdən əvvəl dəstəyin əhatə dairəsini oxuyun.'],
    ],
    'curl_note' => 'Bu nümunə real istifadə xərci yaradır. Açarı mühit dəyişənində saxlayın. Hər məntiqi sorğu üçün identifikatoru bir dəfə yaradın və eyni sorğunu təkrar göndərərkən onu dəyişməyin.',
];
