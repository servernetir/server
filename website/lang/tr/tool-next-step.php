<?php

return [
    'label' => 'ServerNet ile sonraki projeniz',
    'service_information' => 'Sipariş öncesi hizmet bilgileri',
    'status' => 'Hizmet durumu',
    'sla' => 'Hizmet seviyesi sözleşmesi',
    'domain' => [
        'title' => 'Siteniz veya bağlantılarınız için alan adı seçin',
        'description' => 'Alan adını arayın ve sipariş vermeden önce kayıt fiyatını görün. Bu araç ücretsizdir; alan adı satın almanız gerekmez.',
        'action' => 'Alan adı ara',
    ],
    'vps' => [
        'title' => 'Kod kontrolünden uygulamanızı çalıştırmaya',
        'description' => 'Uygulamanız veya test ortamınız için saatlik VPS planlarını, konumları ve başlangıç maliyetini karşılaştırın.',
        'action' => 'Saatlik sunucuları karşılaştır',
    ],
    'hosting' => [
        'title' => 'Web sitenizi yayınlamada bir sonraki adım',
        'description' => 'Site dosyalarınız ve ayarlarınız hazır olduğunda Linux hosting özelliklerini ve plan fiyatlarını inceleyin.',
        'action' => 'Linux hosting incele',
    ],
    'project' => [
        'title' => 'Projeleriniz için ücretsiz araçlar ve hosting',
        'description' => 'ServerNet, bu günlük araçların yanında web hosting hizmeti de sunar. Bir web sitesi hazırlıyorsanız planları ve özellikleri inceleyin.',
        'action' => 'Hosting planlarını gör',
    ],
    'after_calculation' => 'Hesaplamadan sonra',
    'calendar' => [
        'title' => 'Son tarihten önce hatırlatma ister misiniz?',
        'description' => 'Tek bir tarih için takvim bildirimi yeterli. Birden fazla yenileme için n8n iş akışını yerel saatinize göre her gün çalıştırıp yedi gün kalanları belirleyebilirsiniz.',
        'action' => 'n8n barındırma seçenekleri',
        'related' => 'n8n ile iş akışı otomasyonu',
    ],
    'birthday' => [
        'title' => 'Bir sonraki doğum gününe kaç gün kaldı?',
        'description' => 'Bugünle bir sonraki doğum gününü karşılaştırın. Yıllık hatırlatma için gün ve ay yeterli. Doğum yılını paylaşmanız gerekmez.',
        'action' => 'İki tarih arasındaki günü hesapla',
    ],
    'latency' => [
        'title' => 'Kullanıcılarınız için hangi bölge uygun?',
        'description' => 'Testi kullanıcılarınızın ağından günün farklı saatlerinde tekrarlayın. Gecikmeler yakınsa uygulamanın yanıt süresini karşılaştırın. Ping tek başına indirme hızını göstermez.',
        'action' => 'Saatlik VPS bölgelerini karşılaştır',
        'related' => 'Saatlik ve aylık maliyeti hesapla',
    ],
    'payload' => [
        'title' => 'JSON doğrulandıktan sonra API nerede çalışacak?',
        'description' => 'Python web uygulamanız için desteklenen sürümleri kontrol edin. Sürekli çalışan bir iş süreci veya özel sistem paketleri gerekiyorsa VPS seçeneklerine de bakın.',
        'action' => 'API için VPS seçenekleri',
        'related' => 'Python hosting özellikleri',
    ],
    'compute' => [
        'title' => 'Kısa süreli kullanımı bir ayla karşılaştırın',
        'description' => 'Altı saatlik bir iş için saat ücretini altıyla çarpın. Bellek ve trafik kotalarını eşitleyin, kapalı sunucu için ücret alınıp alınmadığını kontrol edin.',
        'action' => 'Bulut sunucu planlarını karşılaştır',
        'related' => 'Saatlik ve aylık ücretlendirme',
    ],
    'render' => [
        'title' => 'ComfyUI ile bir görselin maliyeti ne kadar?',
        'description' => '12 dakikalık işlem bir saatin beşte biridir. Modelin yüklenme süresini ekleyin, toplam maliyeti görsel sayısına bölün ve GPU seçmeden önce VRAM ihtiyacını kontrol edin.',
        'action' => 'GPU belleğini ve fiyatları incele',
        'related' => 'Saatlik GPU ile ComfyUI kullanımı',
    ],
    'tokens' => [
        'title' => 'İstek sayınıza hangi model uygun?',
        'description' => 'Her biri 800 giriş ve 200 çıkış belirteci kullanan 100 istek için 80.000 giriş ve 20.000 çıkış belirtecinin maliyetini ayrı ayrı hesaplayın.',
        'action' => 'Yapay zekâ modellerini karşılaştır',
        'related' => 'API entegrasyon kılavuzu',
    ],
    'names' => [
        'title' => 'Alan adını almadan önce neye bakmalı?',
        'description' => 'Aynı adı iki farklı uzantıyla arayın. İlk yıl ve yenileme ücretlerini ayrı karşılaştırın. Önerilen bir ad daha önce alınmış olabilir.',
        'action' => 'Alan adı uygunluğunu ve fiyatını sorgula',
        'related' => 'Alan adı uzantısı seçimi',
    ],
];
