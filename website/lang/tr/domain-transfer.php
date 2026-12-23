<?php

// Reference snapshot of resources/content/domain-transfer.php (tr).
// The dedicated parity test rejects drift from the shared storefront source.
return [
    'badge' => 'Alan adı transferi',
    'title' => 'Alan adınızı ServerNet’e taşıyın',
    'lead' => 'Alan adınızı ServerNet’e taşıdığınızda ad sunucularınız değişmez. Çoğu uzantıda kayıt süreniz bir yıl uzar.',
    'meta_desc' => 'Alan adınızı 7/24 destekle ServerNet’e taşıyın. Ödeme yapmadan önce gerekli adımları, transfer süresini ve uzantınıza göre yenileme koşullarını inceleyin.',
    'cta' => 'Transferi başlat',
    'cta_note' => 'Başlamak için hesabınıza giriş yapmanız gerekir.',
    'why' => 'Neden transfer etmelisiniz?',
    'why_items' => [
        ['Transferle birlikte yenileme', 'Çoğu uzantıda transfer ücretine bir yıllık yenileme dâhildir. Ödeme yapmadan önce uzantınızın koşullarını kontrol edin.'],
        ['Siteniz ve e-postanız çalışmaya devam etsin', 'Ad sunucularınız değişmez. Transfer boyunca DNS, web barındırma ve e-posta hizmetlerinizi etkin tutun.'],
        ['Tek panel, tek fatura', 'Alan adlarınız, hosting hizmetleriniz ve sunucularınız tek hesapta, tek fatura geçmişinde ve tüm son ödeme tarihlerini görebileceğiniz tek bir yerde toplanır.'],
        ['Yenileme hatırlatmaları', 'Süre dolmadan faturayı düzenler ve sizi bilgilendiririz. Unutulan bir alan adı kaybedilebilir.'],
    ],
    'need' => 'Başlamadan önce',
    'need_p' => 'Mevcut alan adı kayıt kuruluşunuzda bu dört hazırlığı yapın. Bunlardan biri eksikse alan adı sicili isteği reddeder ve yalnızca zaman kaybetmiş olursunuz.',
    'need_items' => [
        ['Transfer kilidini kaldırın', 'Mevcut kayıt kuruluşunuzun panelinde transfer kilidini (clientTransferProhibited) devre dışı bırakın.'],
        ['Yetkilendirme kodu (EPP)', 'Kodu aynı panelden alın. Bu kod alan adının sahiplik anahtarıdır; açık sohbetlerde veya şifrelenmemiş e-postalarda asla paylaşmayın.'],
        ['Kayıt sahibinin e-postasına erişim', 'Onay isteğini alabilmek için WHOIS kaydında alan adı sahibine ait e-posta adresine erişebildiğinizden emin olun.'],
        ['60 günlük transfer kilidini kontrol edin', 'ICANN kuralları uyarınca ilk kayıttan veya son transferden sonra 60 gün boyunca transfer kilidi uygulanabilir.'],
    ],
    'how' => 'Transfer nasıl yapılır?',
    'how_steps' => [
        ['Alan adını girin', 'Uzantıyı sattığımızı ve alan adının gerçekten kayıtlı olduğunu doğrularız. Bu aşamada herhangi bir ödeme yapılmaz.'],
        ['Faturayı ödeyin', 'Talebinizi iletmeden önce faturayı ödeyin. Çoğu uzantıda transfer ücretine bir yıllık yenileme dâhildir.'],
        ['Yetkilendirme kodunu girin', 'Hesabınızdaki alan adı sayfasına EPP kodunu girin. Kodu taleple birlikte kayıt kuruluşuna göndeririz ve saklamayız.'],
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
        ['Transfer sırasında sitem kesintiye uğrar mı?', 'Transferle birlikte kayıt kuruluşunuz değişir, DNS kayıtlarınız aynı kalır. DNS, barındırma ve e-posta hizmetleriniz etkin kaldığı sürece siteniz ve e-postanız çalışmaya devam eder.'],
        ['Alan adımın kalan süresi kaybolur mu?', 'Hayır. Kalan süre korunur ve çoğu uzantıda bu süreye bir yıl eklenir.'],
        ['Yetkilendirme kodunu saklıyor musunuz?', 'Hayır, bu bilinçli bir karardır. Kod sahiplik anahtarıdır; aynı istekle kayıt kuruluşuna gönderilir ve kalıcı olarak saklanmaz. Transfer reddedilirse kodu tekrar isteriz.'],
        ['Transfer başarısız olursa ne olur?', 'Tutarın tamamı hesap bakiyenize iade edilir. Bakiyeyi başka bir hizmette kullanabilir veya transfer başvurusunu yeniden gönderebilirsiniz.'],
        ['Aynı anda kaç alan adını transfer edebilirim?', 'Sınır yoktur; her alan adının ayrı faturası ve yetkilendirme kodu vardır.'],
    ],
    'search_cta' => 'Yeni alan adı kaydet',
    'form_label' => 'Alan adı',
];
