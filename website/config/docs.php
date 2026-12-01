<?php

/*
|--------------------------------------------------------------------------
| مستندات سرورنت — بخش‌بندی (Information Architecture)
|--------------------------------------------------------------------------
| هر بخش یک دسته در سایدبار درختی مستندات است. مقاله‌های هر بخش از دیتابیس
| خوانده می‌شوند (posts با type='kb' و category برابر کلید بخش).
| ترتیب بخش‌ها همین ترتیب آرایه است.
*/

return [
    'sections' => [
        'getting-started' => [
            'icon' => 'rocket',
            'fa' => ['t' => 'شروع کار', 'd' => 'ثبت سفارش، ناحیه کاربری و اولین قدم‌ها'],
            'en' => ['t' => 'Getting Started', 'd' => 'Ordering, client area and first steps'],
            'tr' => ['t' => 'Başlarken', 'd' => 'Sipariş, müşteri paneli ve ilk adımlar'],
            'ru' => ['t' => 'Начало работы', 'd' => 'Заказ, личный кабинет и первые шаги'],
            'az' => ['t' => 'İlk addımlar', 'd' => 'Sifariş, müştəri paneli və ilk addımlar'],
            'fr' => ['t' => 'Premiers pas', 'd' => 'Commande, espace client et premières étapes'],
            'ar' => ['t' => 'البدء', 'd' => 'الطلب ومنطقة العميل والخطوات الأولى'],
        ],
        'hosting' => [
            'icon' => 'server',
            'fa' => ['t' => 'هاست وب', 'd' => 'کنترل‌پنل، آپلود سایت، دیتابیس و وردپرس'],
            'en' => ['t' => 'Web Hosting', 'd' => 'Control panel, uploads, databases and WordPress'],
            'tr' => ['t' => 'Web Hosting', 'd' => 'Kontrol paneli, yükleme, veritabanı ve WordPress'],
            'ru' => ['t' => 'Веб-хостинг', 'd' => 'Панель управления, загрузка файлов, базы данных и WordPress'],
            'az' => ['t' => 'Veb hostinq', 'd' => 'İdarəetmə paneli, fayl yükləmə, verilənlər bazaları və WordPress'],
            'fr' => ['t' => 'Hébergement web', 'd' => 'Panneau de contrôle, téléversements, bases de données et WordPress'],
            'ar' => ['t' => 'استضافة الويب', 'd' => 'لوحة التحكم ورفع الملفات وقواعد البيانات وWordPress'],
        ],
        'servers' => [
            'icon' => 'cpu',
            'fa' => ['t' => 'سرور مجازی و اختصاصی', 'd' => 'اتصال، راه‌اندازی اولیه و مدیریت سرور'],
            'en' => ['t' => 'VPS & Dedicated', 'd' => 'Connecting, initial setup and server management'],
            'tr' => ['t' => 'VPS & Fiziksel Sunucu', 'd' => 'Bağlantı, ilk kurulum ve sunucu yönetimi'],
            'ru' => ['t' => 'VPS и выделенные серверы', 'd' => 'Подключение, первоначальная настройка и управление сервером'],
            'az' => ['t' => 'VPS və ayrılmış serverlər', 'd' => 'Qoşulma, ilkin quraşdırma və serverin idarə edilməsi'],
            'fr' => ['t' => 'VPS et serveurs dédiés', 'd' => 'Connexion, configuration initiale et gestion des serveurs'],
            'ar' => ['t' => 'الخوادم الافتراضية والمخصصة', 'd' => 'الاتصال والإعداد الأولي وإدارة الخادم'],
        ],
        'domains' => [
            'icon' => 'globe',
            'fa' => ['t' => 'دامنه و DNS', 'd' => 'ثبت، انتقال، نیم‌سرور و رکوردهای DNS'],
            'en' => ['t' => 'Domains & DNS', 'd' => 'Registration, transfer, nameservers and DNS records'],
            'tr' => ['t' => 'Alan Adı & DNS', 'd' => 'Kayıt, transfer, nameserver ve DNS kayıtları'],
            'ru' => ['t' => 'Домены и DNS', 'd' => 'Регистрация, перенос, серверы имён и записи DNS'],
            'az' => ['t' => 'Domenlər və DNS', 'd' => 'Qeydiyyat, köçürmə, ad serverləri və DNS qeydləri'],
            'fr' => ['t' => 'Domaines et DNS', 'd' => 'Enregistrement, transfert, serveurs de noms et enregistrements DNS'],
            'ar' => ['t' => 'النطاقات وDNS', 'd' => 'التسجيل والنقل وخوادم الأسماء وسجلات DNS'],
        ],
        'email' => [
            'icon' => 'mail',
            'fa' => ['t' => 'ایمیل', 'd' => 'ساخت اکانت، تنظیم کلاینت و احراز فرستنده'],
            'en' => ['t' => 'Email', 'd' => 'Mailboxes, client setup and sender authentication'],
            'tr' => ['t' => 'E-posta', 'd' => 'Hesap oluşturma, istemci kurulumu ve gönderen doğrulama'],
            'ru' => ['t' => 'Электронная почта', 'd' => 'Почтовые ящики, настройка клиента и аутентификация отправителя'],
            'az' => ['t' => 'Elektron poçt', 'd' => 'Poçt qutuları, poçt proqramının sazlanması və göndərənin doğrulanması'],
            'fr' => ['t' => 'Messagerie', 'd' => 'Boîtes aux lettres, configuration du client et authentification de l’expéditeur'],
            'ar' => ['t' => 'البريد الإلكتروني', 'd' => 'صناديق البريد وإعداد برنامج البريد ومصادقة المرسل'],
        ],
        'cloud' => [
            'icon' => 'cloud',
            'fa' => ['t' => 'سرویس‌های ابری', 'd' => 'زیرساخت ابری، کوبرنتیز، فضای ذخیره‌سازی و CDN'],
            'en' => ['t' => 'Cloud Services', 'd' => 'Cloud infrastructure, Kubernetes, storage and CDN'],
            'tr' => ['t' => 'Bulut Hizmetleri', 'd' => 'Bulut altyapısı, Kubernetes, depolama ve CDN'],
            'ru' => ['t' => 'Облачные сервисы', 'd' => 'Облачная инфраструктура, Kubernetes, хранилище и CDN'],
            'az' => ['t' => 'Bulud xidmətləri', 'd' => 'Bulud infrastrukturu, Kubernetes, yaddaş və CDN'],
            'fr' => ['t' => 'Services cloud', 'd' => 'Infrastructure cloud, Kubernetes, stockage et CDN'],
            'ar' => ['t' => 'الخدمات السحابية', 'd' => 'البنية التحتية السحابية وKubernetes والتخزين وCDN'],
        ],
        'security' => [
            'icon' => 'shield',
            'fa' => ['t' => 'امنیت و SSL', 'd' => 'گواهینامه، فایروال، بکاپ و سخت‌سازی'],
            'en' => ['t' => 'Security & SSL', 'd' => 'Certificates, firewall, backups and hardening'],
            'tr' => ['t' => 'Güvenlik & SSL', 'd' => 'Sertifika, güvenlik duvarı, yedekleme ve sıkılaştırma'],
            'ru' => ['t' => 'Безопасность и SSL', 'd' => 'Сертификаты, межсетевой экран, резервные копии и усиление защиты'],
            'az' => ['t' => 'Təhlükəsizlik və SSL', 'd' => 'Sertifikatlar, şəbəkə ekranı, ehtiyat nüsxələr və sistemin möhkəmləndirilməsi'],
            'fr' => ['t' => 'Sécurité et SSL', 'd' => 'Certificats, pare-feu, sauvegardes et durcissement'],
            'ar' => ['t' => 'الأمان وSSL', 'd' => 'الشهادات وجدار الحماية والنسخ الاحتياطي وتعزيز حماية الأنظمة'],
        ],
        'tools' => [
            'icon' => 'wrench',
            'fa' => ['t' => 'ابزارهای سرورنت', 'd' => 'بررسی DNS و شبکه، سایت‌ساز، دسکتاپ ریموت و تلفن ابری'],
            'en' => ['t' => 'ServerNet Tools', 'd' => 'DNS & network checks, site builder, remote desktop, cloud phone'],
            'tr' => ['t' => 'ServerNet Araçları', 'd' => 'DNS & ağ kontrolü, site kurucu, uzak masaüstü, bulut telefon'],
            'ru' => ['t' => 'Инструменты ServerNet', 'd' => 'Проверка DNS и сети, конструктор сайтов, удалённый рабочий стол и облачная телефония'],
            'az' => ['t' => 'ServerNet alətləri', 'd' => 'DNS və şəbəkə yoxlamaları, sayt qurucusu, uzaq iş masası və bulud telefoniyası'],
            'fr' => ['t' => 'Outils ServerNet', 'd' => 'Vérifications DNS et réseau, création de sites, bureau à distance et téléphonie cloud'],
            'ar' => ['t' => 'أدوات ServerNet', 'd' => 'فحص DNS والشبكة ومنشئ المواقع وسطح المكتب البعيد والهاتف السحابي'],
        ],
        'billing' => [
            'icon' => 'coins',
            'fa' => ['t' => 'حساب کاربری و مالی', 'd' => 'تمدید، ارتقا، فاکتور و تیکت پشتیبانی'],
            'en' => ['t' => 'Account & Billing', 'd' => 'Renewals, upgrades, invoices and support tickets'],
            'tr' => ['t' => 'Hesap & Faturalama', 'd' => 'Yenileme, yükseltme, fatura ve destek talepleri'],
            'ru' => ['t' => 'Учётная запись и оплата', 'd' => 'Продление, смена тарифа, счета и обращения в поддержку'],
            'az' => ['t' => 'Hesab və hesablaşma', 'd' => 'Yeniləmələr, təkmilləşdirmələr, fakturalar və dəstək sorğuları'],
            'fr' => ['t' => 'Compte et facturation', 'd' => 'Renouvellements, mises à niveau, factures et demandes d’assistance'],
            'ar' => ['t' => 'الحساب والفوترة', 'd' => 'التجديدات والترقيات والفواتير وتذاكر الدعم'],
        ],
    ],
];
