<?php

// Reference snapshot of resources/content/domain-transfer.php (tr).
// The dedicated parity test rejects drift from the shared storefront source.
return [
    'badge' => 'Alan adı transferi',
    'title' => 'Alan adınızı ServerNet’e taşıyın',
    'lead' => 'Transfer alan adınızı devre dışı bırakmaz: siteniz ve e-postanız işlem boyunca çalışmaya devam eder ve kayıt süresine bir yıl eklenir.',
    'meta_desc' => 'Alan adınızı sitenizde ve e-postanızda kesinti olmadan ServerNet’e taşıyın. Bir ek yıl ve 7/24 destek dâhil. Adım adım rehber ve ön koşullar.',
    'cta' => 'Transferi başlat',
    'cta_note' => 'Başlamak için hesabınıza giriş yapmanız gerekir.',
    'why' => 'Neden transfer etmelisiniz?',
    'why_items' => [
        ['Bir yıl eklenir', 'Tamamlanan transfer, kayıt süresine bir yıl ekler. Ödediğiniz tutar böylece taşıma ücreti yerine fiilen yenileme ücreti olur.'],
        ['Kesinti olmaz', 'Mevcut ad sunucularınız değiştirilmeden aktarılır. Siz değiştirmeye karar verene kadar hiçbir şey değişmez.'],
        ['Tek panel, tek fatura', 'Alan adlarınız, hosting hizmetleriniz ve sunucularınız tek hesapta, tek fatura geçmişinde ve tüm son ödeme tarihlerini görebileceğiniz tek bir yerde toplanır.'],
        ['Yenileme hatırlatmaları', 'Süre dolmadan faturayı düzenler ve sizi bilgilendiririz. Unutulan bir alan adı kaybedilebilir.'],
    ],
    'need' => 'Başlamadan önce',
    'need_p' => 'Mevcut alan adı kayıt kuruluşunuzda bu dört hazırlığı yapın. Bunlardan biri eksikse alan adı sicili isteği reddeder ve yalnızca zaman kaybetmiş olursunuz.',
    'need_items' => [
        ['Transfer kilidini kaldırın', 'Mevcut kayıt kuruluşunuzun panelinde transfer kilidini (clientTransferProhibited) devre dışı bırakın.'],
        ['Yetkilendirme kodu (EPP)', 'Kodu aynı panelden alın. Bu kod alan adının sahiplik anahtarıdır; açık sohbetlerde veya şifrelenmemiş e-postalarda asla paylaşmayın.'],
        ['Kayıt sahibinin e-postasına erişim', 'Alan adı sicili onay isteğini WHOIS kaydındaki adrese gönderir.'],
        ['Alan adı 60 günden eski olmalı', 'ICANN kuralı: yeni kaydedilen veya yakın zamanda transfer edilen alan adı 60 gün boyunca transfer edilemez.'],
    ],
    'how' => 'Transfer nasıl yapılır?',
    'how_steps' => [
        ['Alan adını girin', 'Uzantıyı sattığımızı ve alan adının gerçekten kayıtlı olduğunu doğrularız. Bu aşamada herhangi bir ödeme yapılmaz.'],
        ['Faturayı ödeyin', 'Transfer ücreti bir yıllık yenilemeyi içerir. Kayıt kuruluşu, başvuru iletildiği anda ücreti tahsil ettiğinden ödeme önce yapılır.'],
        ['Yetkilendirme kodunu girin', 'Panelinizde ilgili alan adının sayfasından kodu girin. Kodu saklamayız; aynı istekle kayıt kuruluşuna aktarılır ve bellekten çıkar.'],
        ['Onay ve teslim', 'Mevcut kayıt kuruluşu genellikle beş iş günü içinde onay verir. Sonuç ister olumlu ister olumsuz olsun, size bildirilir.'],
    ],
    'honest' => 'Bilmeniz gerekenler',
    'honest_items' => [
        'Transfer anında gerçekleşmez. Alan adı sicilinin onay süresi beş iş gününe kadar uzayabilir ve bu süre bizim kontrolümüzde değildir.',
        'Mevcut kayıt kuruluşu veya kayıt sahibi isteği reddederse transfer gerçekleşmez ve **tutarın tamamı hesap bakiyenize iade edilir**.',
        'İran’ın ulusal uzantıları (.ir ve alt alan adları) bu kanal üzerinden transfer edilmez; doğrudan IRNIC üzerinden yönetilir.',
        'Bazı uzantılarda transfer kayıt süresine bir yıl eklemez. Bu, bizim değil alan adı sicilinin kuralıdır. Ödeme yapmadan önce ilgili uzantının fiyatı ve koşulları gösterilir.',
    ],
    'faq' => 'Sık sorulan sorular',
    'faqs' => [
        ['Transfer sırasında sitem kesintiye uğrar mı?', 'Hayır. Ad sunucularınız ve DNS kayıtlarınız değişmez; transfer yalnızca alan adının kayıt kuruluşunu değiştirir. Siteniz ve e-postanız işlem boyunca çalışmaya devam eder.'],
        ['Alan adımın kalan süresi kaybolur mu?', 'Hayır. Mevcut bitiş tarihi korunur ve üzerine bir yıl eklenir.'],
        ['Yetkilendirme kodunu saklıyor musunuz?', 'Hayır, bu bilinçli bir karardır. Kod sahiplik anahtarıdır; aynı istekle kayıt kuruluşuna gönderilir ve kalıcı olarak saklanmaz. Transfer reddedilirse kodu tekrar isteriz.'],
        ['Transfer başarısız olursa ne olur?', 'Tutarın tamamı hesap bakiyenize iade edilir. Bakiyeyi başka bir hizmette kullanabilir veya transfer başvurusunu yeniden gönderebilirsiniz.'],
        ['Aynı anda kaç alan adını transfer edebilirim?', 'Sınır yoktur; her alan adının ayrı faturası ve yetkilendirme kodu vardır.'],
    ],
    'search_cta' => 'Yeni alan adı kaydet',
    'form_label' => 'Alan adı',
];
