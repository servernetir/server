<?php

return [
    'heading' => 'Öz virtual serverinizdə n8n hostinqi',
    'intro' => 'ServerNet n8n-i ayrıca Linux virtual serverində təqdim edir. Ödəniş təsdiqləndikdən sonra server avtomatik yaradılır, n8n və PostgreSQL quraşdırılır, ayrıca subdomen və HTTPS sazlanır. Ünvan, giriş üçün e-poçt və ilkin parol şəxsi kabinetin «Xidmətlər» bölməsində göstərilir.',
    'difference_title' => 'ServerNet n8n hostinqinə nələr daxildir?',
    'differences' => [
        ['title' => 'Ayrıca server və məlumatlar', 'text' => 'Hər sifarişin öz virtual maşını və ayrıca saxlanan tətbiq məlumatları var. n8n və PostgreSQL eyni maşında quraşdırılır. Paylaşılan prosessor resursları olan tarif xüsusi fiziki nüvələr vəd etmir.'],
        ['title' => 'Seçimdən istifadəyə qədər bir kabinet', 'text' => 'Ölkəni, server resurslarını və ödəniş müddətini seçin. Serverin yaradılmasını, quraşdırmanı və HTTPS-in hazır olmasını kabinetdə izləyin, sonra iş məkanınızı açın.'],
        ['title' => 'Layihəyə uyğun ödəniş müddəti', 'text' => 'Almaniyada saatlıq və ya müddətli öncədən ödəniş mümkündür. Türkiyədə bir, üç, altı və ya on iki ayı seçə bilərsiniz. Ödənişdən əvvəl qüvvədə olan qiyməti və yekun hesabı yoxlayın.'],
    ],
    'rates_title' => 'Ölkələr üzrə n8n üçün başlanğıc qiymətlər',
    'rates_note' => 'Cədvəl hər ölkədə hazırda sifariş edilə bilən ən münasib tarifi göstərir. Qiymətlərə vergi daxil deyil. Sifariş zamanı mövcudluq, cari qiymət və yekun məbləğ yenidən yoxlanılır.',
    'starting' => 'Aylıq başlanğıc qiyməti',
    'hourly' => 'Bu tarifin saatlıq qiyməti',
    'periodic' => 'Yalnız müddətli öncədən ödəniş',
    'sizing_title' => 'n8n üçün nə qədər RAM və prosessor resursu lazımdır?',
    'sizing_intro' => 'Bu kataloqda tariflər 2 GB operativ yaddaşdan başlayır. Real ehtiyac eyni vaxtda işləyən axınların sayından, məlumatların həcmindən və istifadə olunan qovşaqlardan asılıdır. Yaddaşın həcminə əsaslanaraq sabit icra sayı və ya performans vəd etmək olmaz.',
    'sizing' => [
        ['title' => 'İlk ssenarilər və sınaq', 'text' => 'Formalar, vebhuklar və sadə inteqrasiyalar üçün kiçik tariflə başlayın, sonra iş axınlarınızın faktiki yaddaş istifadəsini ölçün.'],
        ['title' => 'Biznes prosesləri', 'text' => 'CRM sinxronizasiyası, sifarişlərin emalı və planlı hesabatlar üçün daxil olan məlumatın həcmini və eyni vaxtda düşən yükü nəzərə alın. Vacib prosesi köçürməzdən əvvəl yük sınağı aparın.'],
        ['title' => 'Məlumatların emalı və süni intellekt', 'text' => 'Faylların emalı, kod qovşaqları və böyük həcmli giriş məlumatları daha çox yaddaş tələb edə bilər. Xarici süni intellekt API açarları və istifadəyə görə ödənişlər n8n hostinqindən ayrıdır.'],
    ],
    'faq_title' => 'n8n hostinqi barədə tez-tez verilən suallar',
    'faqs' => [
        ['q' => 'ServerNet-də n8n sifarişinə nələr daxildir?', 'a' => 'Ayrıca Linux virtual serveri, n8n və PostgreSQL quraşdırılması, HTTPS ilə ayrıca subdomen və şəxsi kabinetdə giriş məlumatları. İş axınlarının hazırlanması və xarici xidmət hesablarının qoşulması sizin öhdənizdədir.'],
        ['q' => 'Almaniyada n8n hostinqinə saatlıq ödəniş edə bilərəm?', 'a' => 'Bəli. Almaniyada uyğun tariflərdə saatlıq, bir, üç, altı və ya on iki aylıq ödəniş mümkündür. Saatlıq xidməti işə salmaq üçün balansınızda ən azı 24 saatlıq məbləğ olmalıdır. Sonrakı istifadə haqqı balansdan çıxılır.'],
        ['q' => 'Türkiyədə n8n üçün saatlıq ödəniş varmı?', 'a' => 'Xeyr. Türkiyədə infrastruktur aylıq əsasda təmin edilir. Bu ölkə üçün bir, üç, altı və ya on iki aylıq müddəti seçə bilərsiniz.'],
        ['q' => 'Quraşdırma avtomatikdirmi və giriş məlumatları harada görünür?', 'a' => 'Ödəniş təsdiqləndikdən sonra server avtomatik yaradılır, quraşdırma aparılır və HTTPS yoxlanılır. Kabinetdəki n8n kartında əvvəlcə hazırlıq vəziyyətini, sonra xidmət ünvanını və giriş e-poçtunu görəcəksiniz. İlkin parolu ayrıca göstərmək və ya köçürmək olar. İlk girişdən sonra parolu dəyişin. Dəqiq təhvil müddətinə zəmanət verilmir.'],
        ['q' => 'Tarif limitsiz iş axını icrasına zəmanət verirmi?', 'a' => 'Qiymət server resurslarına əsaslanır. İcra imkanları yaddaşdan, prosessordan, giriş məlumatının həcmindən, paralel yükdən və qoşulan xidmətlərin məhdudiyyətlərindən asılıdır. Limitsiz icraya və ya sabit icra müddətinə zəmanət verilmir.'],
        ['q' => 'Dəstək və ehtiyat nüsxə xidmətinə nələr daxildir?', 'a' => 'Dəstək n8n-in quraşdırılması və işlək girişlə bağlı köməyi əhatə edir. İş axınlarının hazırlanması, xarici API ödənişləri və müntəzəm idarə olunan ehtiyat nüsxələr bu tarifin əhatəsinə daxil deyil. Vacib məlumatlar üçün kənar ehtiyat nüsxə yaradın və bərpanı sınaqdan keçirin.'],
        ['q' => 'Qiymətlər necə yenilənir?', 'a' => 'Qiymətlər cari server kataloquna əsaslanır və sifariş zamanı yenidən hesablanır. Uzunmüddətli öncədən ödəniş hesablanarkən aylıq tarif əsas götürülür. Vergi və yekun məbləğ ilkin hesab-fakturada göstərilir.'],
    ],
    'guide_title' => 'Vacib iş axınlarını köçürməzdən əvvəl',
    'guide_text' => 'İş axınlarını, giriş məlumatlarını və şifrələmə açarını ehtiyat nüsxə planına daxil edin. Məlumatları bərpa edə bildiyinizi sınaqla yoxlayın.',
    'guide_link' => 'n8n üçün ehtiyat nüsxə və köçürmə təlimatı (ingiliscə)',
    'contact' => 'Xidmət seçimində kömək alın',
];
