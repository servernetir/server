<?php

return [
    'title' => 'Alan adı bağlantısı',
    'loading' => 'Kontrol ediliyor…',
    'loading_note' => 'Alan adının ad sunucuları bu hosting sunucusuyla karşılaştırılıyor.',
    'current' => 'Mevcut ad sunucuları',
    'expected' => 'Bu hosting için ad sunucuları',
    'checked' => 'Son kontrol',
    'recheck' => 'Tekrar kontrol et',
    'whois' => 'Bu alan adı için Whois',
    'preserved_note' => 'Mevcut alan adı kayıtlarınız ve DNS hizmetiniz korunmuştur. Sitenizi taşımak için mevcut ayarları kontrol edip yalnızca gerekli web kayıtlarını değiştirin; e-posta ve diğer hizmet kayıtlarını koruyun. Doğru ad sunucuları, sitenin yeni hostinge yönlendiğini tek başına doğrulamaz.',
    'preserved_web_ip' => 'Siteniz için yeni hostingin genel IP adresi:',
    'states' => [
        'correct' => 'Ad sunucuları doğru ayarlanmış',
        'mismatch' => 'Ad sunucuları bu hostingden farklı',
        'missing' => 'Genel DNS üzerinde ad sunucusu bulunamadı',
        'unknown' => 'Şu anda kontrol edilemiyor',
        'unconfigured' => 'Hosting ayarları destek incelemesi gerektiriyor',
        'managed' => 'ServerNet tarafından yönetilen alt alan adı',
    ],
    'notes' => [
        'correct' => 'Genel ad sunucuları bu hostingle eşleşiyor. Bu kontrol site erişimini veya SSL’i doğrulamaz.',
        'mismatch' => 'Doğrudan bağlantı için aşağıdaki ad sunucularını alan adı kayıt firmanızda ayarlayın. Bilerek Cloudflare veya başka bir DNS sağlayıcısı kullanıyorsanız kayıtlarını hostinginize yönlendirin; farklı ad sunucuları tek başına bir site arızası değildir. Değişiklikler 48 saate kadar sürebilir.',
        'missing' => 'Alan adını ve kaydını kontrol edin, ardından aşağıdaki ad sunucularını kayıt firmanızda ayarlayın. DNS değişiklikleri 48 saate kadar sürebilir.',
        'unknown' => 'Geçerli sorgu sonucu alınamadı. Bu, ayarların yanlış olduğu anlamına gelmez. Daha sonra tekrar deneyin.',
        'unconfigured' => 'Bu hosting sunucusunun ad sunucusu ayarları henüz tamamlanmamış. Desteğe başvurun; başka bir hostingin ad sunucularını kullanmayın.',
        'managed' => 'Bu alt alan adının DNS’ini ServerNet yönetir. Ana alan adının ad sunucularını değiştirmeniz gerekmez.',
    ],
];
