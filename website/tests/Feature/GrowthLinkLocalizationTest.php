<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GrowthLinkLocalizationTest extends TestCase
{
    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const EXPECTED = [
        'Compare hourly VPS rates and billing conditions' => [
            'ru' => 'Сравните почасовые тарифы VPS и условия оплаты',
            'az' => 'Saatlıq VPS tariflərini və ödəniş şərtlərini müqayisə edin',
            'fr' => 'Comparez les tarifs des VPS à l’heure et les conditions de facturation',
            'ar' => 'قارن أسعار VPS بالساعة وشروط الفوترة',
        ],
        'Choose a card and app on hourly GPU' => [
            'ru' => 'Выберите видеокарту и приложение для почасового GPU',
            'az' => 'Saatlıq GPU üçün videokart və tətbiq seçin',
            'fr' => 'Choisissez une carte graphique et une application pour un GPU à l’heure',
            'ar' => 'اختر بطاقة رسومية وتطبيقًا لخدمة GPU بالساعة',
        ],
        'Choose a card and application for hourly GPU rental' => [
            'ru' => 'Выберите видеокарту и приложение для почасовой аренды GPU',
            'az' => 'Saatlıq GPU icarəsi üçün videokart və tətbiq seçin',
            'fr' => 'Choisissez une carte graphique et une application pour la location de GPU à l’heure',
            'ar' => 'اختر بطاقة رسومية وتطبيقًا لاستئجار GPU بالساعة',
        ],
        'Compare hourly VPS prices and billing conditions' => [
            'ru' => 'Сравните цены на почасовые VPS и условия оплаты',
            'az' => 'Saatlıq VPS qiymətlərini və ödəniş şərtlərini müqayisə edin',
            'fr' => 'Comparez les prix des VPS à l’heure et les conditions de facturation',
            'ar' => 'قارن أسعار VPS بالساعة وشروط الفوترة',
        ],
        'GPU rental for graphics and model workloads' => [
            'ru' => 'Аренда GPU для графики и работы с моделями',
            'az' => 'Qrafika və model işləri üçün GPU icarəsi',
            'fr' => 'Location de GPU pour les traitements graphiques et les modèles',
            'ar' => 'استئجار GPU لأعمال الرسوميات والنماذج',
        ],
        'Compare Linux hosting environments for PHP' => [
            'ru' => 'Сравните среды Linux-хостинга для PHP',
            'az' => 'PHP üçün Linux hostinq mühitlərini müqayisə edin',
            'fr' => 'Comparez les environnements d’hébergement Linux pour PHP',
            'ar' => 'قارن بيئات استضافة Linux لتطبيقات PHP',
        ],
        'Compare hourly VPS options for an isolated PHP upgrade test' => [
            'ru' => 'Сравните почасовые VPS для изолированного тестирования обновления PHP',
            'az' => 'PHP yeniləməsini ayrıca sınaqdan keçirmək üçün saatlıq VPS seçimlərini müqayisə edin',
            'fr' => 'Comparez les VPS à l’heure pour tester une mise à niveau de PHP dans un environnement isolé',
            'ar' => 'قارن خيارات VPS بالساعة لاختبار ترقية PHP في بيئة معزولة',
        ],
        'Hosting your own Discord bot: compare VPS options (not a community invite)' => [
            'ru' => 'Размещение собственного Discord-бота: сравните варианты VPS (не приглашение в сообщество)',
            'az' => 'Öz Discord botunuzun hostinqi: VPS seçimlərini müqayisə edin (icma dəvəti deyil)',
            'fr' => 'Hébergez votre propre bot Discord : comparez les offres VPS (pas une invitation communautaire)',
            'ar' => 'استضافة بوت Discord الخاص بك: قارن خيارات VPS (وليست دعوة إلى مجتمع)',
        ],
        'Compare Linux hosting resources for your WordPress site' => [
            'ru' => 'Сравните ресурсы Linux-хостинга для сайта на WordPress',
            'az' => 'WordPress saytınız üçün Linux hostinq resurslarını müqayisə edin',
            'fr' => 'Comparez les ressources d’hébergement Linux pour votre site WordPress',
            'ar' => 'قارن موارد استضافة Linux لموقع WordPress الخاص بك',
        ],
        'Check your public website’s SEO and health' => [
            'ru' => 'Проверьте SEO и состояние вашего общедоступного сайта',
            'az' => 'İctimai veb-saytınızın SEO və sağlamlıq hesabatını yoxlayın',
            'fr' => 'Vérifiez le référencement et l’état de santé de votre site public',
            'ar' => 'تحقق من تحسين محركات البحث وسلامة موقعك العام',
        ],
        'Ready-to-use hourly GPU apps for ComfyUI and Jupyter' => [
            'ru' => 'Готовые приложения на почасовом GPU для ComfyUI и Jupyter',
            'az' => 'ComfyUI və Jupyter üçün hazır saatlıq GPU tətbiqləri',
            'fr' => 'Applications GPU à l’heure prêtes à l’emploi pour ComfyUI et Jupyter',
            'ar' => 'تطبيقات GPU جاهزة بالساعة لـ ComfyUI وJupyter',
        ],
        'Hourly VPS for a self-managed n8n installation' => [
            'ru' => 'Почасовой VPS для самостоятельной установки n8n',
            'az' => 'Özünüz idarə etdiyiniz n8n quraşdırması üçün saatlıq VPS',
            'fr' => 'VPS à l’heure pour une installation n8n autogérée',
            'ar' => 'VPS بالساعة لتثبيت n8n مُدار ذاتيًا',
        ],
        'Hourly VPS for background workers and OS control' => [
            'ru' => 'Почасовой VPS для фоновых процессов и управления ОС',
            'az' => 'Fon prosesləri və əməliyyat sisteminə nəzarət üçün saatlıq VPS',
            'fr' => 'VPS à l’heure pour les processus en arrière-plan et le contrôle du système d’exploitation',
            'ar' => 'VPS بالساعة لتشغيل العمليات في الخلفية والتحكم في نظام التشغيل',
        ],
        'Compare Python hosting plans for Django and Flask' => [
            'ru' => 'Сравните тарифы Python-хостинга для Django и Flask',
            'az' => 'Django və Flask üçün Python hostinq planlarını müqayisə edin',
            'fr' => 'Comparez les offres d’hébergement Python pour Django et Flask',
            'ar' => 'قارن خطط استضافة Python لتطبيقات Django وFlask',
        ],
        'Hourly VPS for WebSockets and persistent background workers' => [
            'ru' => 'Почасовой VPS для WebSocket и постоянно работающих фоновых процессов',
            'az' => 'WebSocket və fasiləsiz işləyən fon prosesləri üçün saatlıq VPS',
            'fr' => 'VPS à l’heure pour les connexions WebSocket et les processus en arrière-plan persistants',
            'ar' => 'VPS بالساعة لاتصالات WebSocket والعمليات المستمرة في الخلفية',
        ],
        'Compress an image after cropping' => [
            'ru' => 'Сожмите изображение после обрезки',
            'az' => 'Şəkli kəsdikdən sonra sıxın',
            'fr' => 'Compressez une image après le recadrage',
            'ar' => 'اضغط الصورة بعد قصها',
        ],
        'Build CSS triangles and compare methods' => [
            'ru' => 'Создавайте CSS-треугольники и сравнивайте методы',
            'az' => 'CSS üçbucaqları yaradın və üsulları müqayisə edin',
            'fr' => 'Créez des triangles CSS et comparez les méthodes',
            'ar' => 'أنشئ مثلثات CSS وقارن الطرق',
        ],
    ];

    public function test_every_dynamic_growth_title_has_the_complete_locale_shape(): void
    {
        $titles = $this->titles();

        $this->assertCount(17, $titles);
        $this->assertSame(array_keys(self::EXPECTED), array_keys($titles));
        foreach ($titles as $english => $title) {
            $this->assertSame(self::LOCALES, array_keys($title), $english);
            foreach (self::LOCALES as $locale) {
                $this->assertIsString($title[$locale], $english.' / '.$locale);
                $this->assertNotSame('', trim($title[$locale]), $english.' / '.$locale);
            }
        }
    }

    public function test_target_values_are_reviewed_native_copy_not_a_reference_fallback(): void
    {
        foreach ($this->titles() as $english => $title) {
            foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
                $this->assertSame(self::EXPECTED[$english][$locale], $title[$locale], $english.' / '.$locale);
                $this->assertNotSame($title['en'], $title[$locale], $english.' / '.$locale);
                $this->assertNotSame($title['fa'], $title[$locale], $english.' / '.$locale);
                $this->assertDoesNotMatchRegularExpression('~https?://|<[^>]+>|:[a-z_]+~i', $title[$locale], $english.' / '.$locale);
            }
        }
    }

    public function test_routes_parameters_and_existing_reference_copy_are_unchanged(): void
    {
        $this->assertSame([
            'article-how-to-choose-a-vps|vps.hourly|[]|Compare hourly VPS rates and billing conditions',
            'article-gpu-servers-for-ai|gpu|[]|Choose a card and app on hourly GPU',
            'article-gpu-server-selection|gpu|[]|Choose a card and application for hourly GPU rental',
            'article-hourly-vs-monthly-billing|vps.hourly|[]|Compare hourly VPS prices and billing conditions',
            'hourly|gpu|[]|GPU rental for graphics and model workloads',
            'article-php-version-upgrade-guide|hosting|{"slug":"linux"}|Compare Linux hosting environments for PHP',
            'article-php-version-upgrade-guide|vps.hourly|[]|Compare hourly VPS options for an isolated PHP upgrade test',
            'article-iranian-discord-servers|catalog|{"category":"vps","slug":"discord"}|Hosting your own Discord bot: compare VPS options (not a community invite)',
            'article-wordpress-speed-optimization|hosting|{"slug":"linux"}|Compare Linux hosting resources for your WordPress site',
            'article-wordpress-speed-optimization|tools|{"slug":"seo"}|Check your public website’s SEO and health',
            'gpu-vps|gpu|[]|Ready-to-use hourly GPU apps for ComfyUI and Jupyter',
            'n8n|vps.hourly|[]|Hourly VPS for a self-managed n8n installation',
            'python|vps.hourly|[]|Hourly VPS for background workers and OS control',
            'article-python-hosting-django-flask-deployment|hosting|{"slug":"python"}|Compare Python hosting plans for Django and Flask',
            'article-python-hosting-django-flask-deployment|vps.hourly|[]|Hourly VPS for WebSockets and persistent background workers',
            'image-cropper|webtools|{"slug":"image-compressor"}|Compress an image after cropping',
            'clip-path-generator|webtools|{"slug":"css-triangle"}|Build CSS triangles and compare methods',
        ], $this->routeSignatures());

        $this->assertSame(11, $this->postReferences());
    }

    public static function technicalTokenProvider(): array
    {
        return [
            ['Compare hourly VPS rates and billing conditions', ['VPS']],
            ['Choose a card and app on hourly GPU', ['GPU']],
            ['Choose a card and application for hourly GPU rental', ['GPU']],
            ['Compare hourly VPS prices and billing conditions', ['VPS']],
            ['GPU rental for graphics and model workloads', ['GPU']],
            ['Compare Linux hosting environments for PHP', ['Linux', 'PHP']],
            ['Compare hourly VPS options for an isolated PHP upgrade test', ['VPS', 'PHP']],
            ['Hosting your own Discord bot: compare VPS options (not a community invite)', ['Discord', 'VPS']],
            ['Compare Linux hosting resources for your WordPress site', ['Linux', 'WordPress']],
            ['Ready-to-use hourly GPU apps for ComfyUI and Jupyter', ['GPU', 'ComfyUI', 'Jupyter']],
            ['Hourly VPS for a self-managed n8n installation', ['VPS', 'n8n']],
            ['Compare Python hosting plans for Django and Flask', ['Python', 'Django', 'Flask']],
            ['Hourly VPS for WebSockets and persistent background workers', ['VPS', 'WebSocket']],
            ['Build CSS triangles and compare methods', ['CSS']],
        ];
    }

    #[DataProvider('technicalTokenProvider')]
    public function test_product_and_protocol_tokens_survive_translation(string $english, array $tokens): void
    {
        $title = $this->titles()[$english];
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            foreach ($tokens as $token) {
                $this->assertStringContainsString($token, $title[$locale], $english.' / '.$locale.' / '.$token);
            }
        }
    }

    private function titles(): array
    {
        $titles = [];
        foreach ($this->config() as $links) {
            foreach ($links as $link) {
                if (isset($link['title'])) {
                    $titles[$link['title']['en']] = $link['title'];
                }
            }
        }

        return $titles;
    }

    private function routeSignatures(): array
    {
        $signatures = [];
        foreach ($this->config() as $group => $links) {
            foreach ($links as $link) {
                if (isset($link['title'])) {
                    $signatures[] = implode('|', [
                        $group,
                        $link['route'],
                        json_encode($link['parameters'] ?? [], JSON_UNESCAPED_SLASHES),
                        $link['title']['en'],
                    ]);
                }
            }
        }

        return $signatures;
    }

    private function postReferences(): int
    {
        $count = 0;
        foreach ($this->config() as $links) {
            foreach ($links as $link) {
                $count += isset($link['post']) ? 1 : 0;
            }
        }

        return $count;
    }

    private function config(): array
    {
        return require config_path('growth.php');
    }
}
