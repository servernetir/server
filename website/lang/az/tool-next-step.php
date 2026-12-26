<?php

return [
    'label' => 'ServerNet ilə növbəti layihəniz',
    'service_information' => 'Sifarişdən əvvəl xidmət məlumatları',
    'status' => 'Xidmət vəziyyəti',
    'sla' => 'Xidmət səviyyəsi razılaşması',
    'domain' => [
        'title' => 'Saytınız və ya keçidləriniz üçün domen seçin',
        'description' => 'Domen adı axtarın və sifarişdən əvvəl qeydiyyat qiymətini yoxlayın. Bu alət pulsuzdur və domen alışı tələb etmir.',
        'action' => 'Domenləri axtarın',
    ],
    'vps' => [
        'title' => 'Kodun yoxlanmasından tətbiqin işə salınmasınadək',
        'description' => 'Tətbiq və ya sınaq mühiti üçün saatlıq VPS planlarını, məkanları və başlanğıc xərclərini müqayisə edin.',
        'action' => 'Saatlıq serverləri müqayisə edin',
    ],
    'hosting' => [
        'title' => 'Veb-saytınızı yayımlamaqda növbəti addım',
        'description' => 'Sayt faylları və parametrləriniz hazır olduqda Linux hostinq imkanlarını və plan qiymətlərini araşdırın.',
        'action' => 'Linux hostinqi araşdırın',
    ],
    'project' => [
        'title' => 'Layihələriniz üçün pulsuz alətlər və hostinq',
        'description' => 'ServerNet bu gündəlik alətlərlə yanaşı veb-sayt hostinqi də təqdim edir. Sayt qurursunuzsa, planları və imkanları araşdırın.',
        'action' => 'Hostinq planlarına baxın',
    ],
    'after_calculation' => 'Hesablamadan sonra',
    'calendar' => [
        'title' => 'Son tarixdən əvvəl xatırlatma lazımdır?',
        'description' => 'Bir tarix üçün təqvim bildirişi kifayətdir. Bir neçə yenilənmə tarixini izləyirsinizsə, n8n-də hər gün yerli vaxtla yoxlama qurub yeddi gün qalanları seçin.',
        'action' => 'n8n hostinqinə baxın',
        'related' => 'n8n ilə işlərin avtomatlaşdırılması',
    ],
    'birthday' => [
        'title' => 'Növbəti ad gününə neçə gün qalıb?',
        'description' => 'Bugünkü tarixlə növbəti ad gününü müqayisə edin. İllik xatırlatma üçün gün və ay kifayətdir. Doğum ilini göstərməyə ehtiyac yoxdur.',
        'action' => 'İki tarix arasındakı günləri hesablayın',
    ],
    'latency' => [
        'title' => 'İstifadəçiləriniz üçün hansı region uyğundur?',
        'description' => 'Testi istifadəçilərin şəbəkəsindən günün müxtəlif saatlarında təkrarlayın. Gecikmə oxşardırsa, tətbiqin cavab müddətini müqayisə edin. Təkcə ping endirmə sürətini göstərmir.',
        'action' => 'Saatlıq VPS regionlarını müqayisə edin',
        'related' => 'Saatlıq və aylıq xərci hesablayın',
    ],
    'payload' => [
        'title' => 'JSON yoxlanandan sonra API harada işləyəcək?',
        'description' => 'Python veb tətbiqi üçün dəstəklənən versiyaları yoxlayın. Daim işləyən fon prosesi və ya xüsusi sistem paketləri lazımdırsa, VPS variantlarına da baxın.',
        'action' => 'API üçün VPS seçimləri',
        'related' => 'Python hostinqinin imkanları',
    ],
    'compute' => [
        'title' => 'Qısa işi bir aylıq istifadə ilə müqayisə edin',
        'description' => 'Altı saatlıq iş üçün saatlıq qiyməti altıya vurun. Yaddaş və trafik limitlərini tutuşdurun, söndürülmüş serverə görə ödəniş tutulub-tutulmadığını yoxlayın.',
        'action' => 'Bulud serveri planlarını müqayisə edin',
        'related' => 'Saatlıq və aylıq ödəniş qaydaları',
    ],
    'render' => [
        'title' => 'ComfyUI ilə bir şəklin xərci nə qədərdir?',
        'description' => '12 dəqiqəlik emal bir saatın beşdə birini tutur. Modelin yüklənmə müddətini də nəzərə alın, xərci şəkil sayına bölün və GPU seçərkən video yaddaşı yoxlayın.',
        'action' => 'GPU yaddaşına və qiymətlərə baxın',
        'related' => 'Saatlıq GPU-da ComfyUI qurulması',
    ],
    'tokens' => [
        'title' => 'Sorğu sayınıza hansı model uyğundur?',
        'description' => 'Hər biri 800 giriş və 200 çıxış tokeni işlədən 100 sorğu üçün 80 000 giriş və 20 000 çıxış tokeninin xərcini ayrı hesablayın.',
        'action' => 'Süni intellekt modellərini müqayisə edin',
        'related' => 'API inteqrasiyası üzrə təlimat',
    ],
    'names' => [
        'title' => 'Domeni qeydiyyatdan əvvəl necə yoxlamaq olar?',
        'description' => 'Eyni adı iki fərqli sonluqla axtarın. İlk ilin və uzatmanın qiymətlərini ayrıca müqayisə edin. Təklif olunan ad artıq qeydiyyatda ola bilər.',
        'action' => 'Domenin mövcudluğunu və qiymətini yoxlayın',
        'related' => 'Domen sonluğunun seçilməsi',
    ],
];
