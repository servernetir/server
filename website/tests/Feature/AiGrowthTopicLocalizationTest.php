<?php

namespace Tests\Feature;

use App\Services\Growth\GrowthAutopilot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class AiGrowthTopicLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const EXPECTED = [
        'ru' => [
            'Как выбрать ресурсы почасового сервера для пилотного проекта?',
            'Планирование памяти GPU: от экспериментов до сервиса',
            'Как управлять API-ключами и лимитами расходов в проектах ИИ?',
            'Чек-лист запуска транзакционных писем для нового продукта',
            'Когда переходить с виртуального хостинга на виртуальный сервер?',
            'Чек-лист SPF, DKIM и DMARC для продуктовой почты',
            'Обработка ошибок и лимитов запросов при подключении к API ИИ',
            'Выбор среды для запуска модели: ноутбук, визуальный процесс или API',
            'Чек-лист завершения пилотного проекта: резервные копии и безопасное удаление сервера',
            'Чек-лист переноса сайта с учетом DNS и электронной почты',
        ],
        'az' => [
            'Pilot layihə üçün saatlıq server resurslarını necə seçmək olar?',
            'Təcrübədən xidmətə qədər GPU yaddaşının planlaşdırılması',
            'Süni intellekt layihələrində API açarlarını və xərc limitlərini necə idarə etmək olar?',
            'Yeni məhsul üçün tranzaksiya e-poçtunun işə salınması üzrə yoxlama siyahısı',
            'Paylaşılan hostinqdən virtual serverə nə vaxt keçmək lazımdır?',
            'Məhsul e-poçtu üçün SPF, DKIM və DMARC yoxlama siyahısı',
            'Süni intellekt API-sinə qoşularkən xətaların və sorğu limitlərinin idarə edilməsi',
            'Modelin icra mühitinin seçilməsi: notbuk, vizual iş axını və ya API',
            'Pilot layihənin tamamlanması üçün yoxlama siyahısı: ehtiyat nüsxə və serverin təhlükəsiz silinməsi',
            'DNS və e-poçtu nəzərə alan sayt köçürmə yoxlama siyahısı',
        ],
        'fr' => [
            'Comment choisir les ressources d’un serveur horaire pour un projet pilote ?',
            'Planifier la mémoire GPU, de l’expérimentation au service',
            'Comment gérer les clés API et les plafonds de dépenses d’un projet d’IA ?',
            'Checklist de mise en place des e-mails transactionnels pour un nouveau produit',
            'Quand passer d’un hébergement mutualisé à un serveur virtuel ?',
            'Checklist SPF, DKIM et DMARC pour les e-mails d’un produit',
            'Gérer les erreurs et les limites de requêtes lors d’une intégration à une API d’IA',
            'Choisir l’environnement d’exécution d’un modèle : notebook, workflow visuel ou API',
            'Checklist de fin de projet pilote : sauvegarde et suppression sécurisée du serveur',
            'Checklist de migration d’un site couvrant le DNS et les e-mails',
        ],
        'ar' => [
            'كيف تختار موارد خادم بالساعة لمشروع تجريبي؟',
            'تخطيط ذاكرة GPU من التجارب إلى الخدمة',
            'كيف تدير مفاتيح API وحدود الإنفاق في مشاريع الذكاء الاصطناعي؟',
            'قائمة تحقق لإعداد البريد الإلكتروني للمعاملات لمنتج جديد',
            'متى تنتقل من الاستضافة المشتركة إلى خادم افتراضي؟',
            'قائمة تحقق لإعداد SPF وDKIM وDMARC لبريد المنتج',
            'معالجة الأخطاء وحدود الطلبات عند التكامل مع API للذكاء الاصطناعي',
            'اختيار بيئة تشغيل النموذج: دفتر ملاحظات أو سير عمل مرئي أو API',
            'قائمة تحقق لإنهاء مشروع تجريبي: النسخ الاحتياطي والحذف الآمن للخادم',
            'قائمة تحقق لنقل موقع مع مراعاة DNS والبريد الإلكتروني',
        ],
    ];

    public function test_all_ten_dynamic_topic_maps_have_native_seven_locale_shapes(): void
    {
        $topics = config('ai_growth.autopilot_topics');

        $this->assertCount(10, $topics);
        foreach ($topics as $index => $topic) {
            $this->assertSame(['path', ...self::ALL_LOCALES], array_keys($topic), 'topic '.$index.' locale order/shape differs.');
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertIsString($topic[$locale], 'topic '.$index.'/'.$locale);
                $this->assertNotSame('', trim($topic[$locale]), 'topic '.$index.'/'.$locale.' is empty.');
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($topic['en'], $topic[$locale], 'topic '.$index.'/'.$locale.' copies English.');
                $this->assertNotSame($topic['fa'], $topic[$locale], 'topic '.$index.'/'.$locale.' copies Persian.');
            }
        }
    }

    public function test_locale_loader_selects_reviewed_topics_and_preserves_technical_literals(): void
    {
        $topics = config('ai_growth.autopilot_topics');
        $literals = [1 => ['GPU'], 2 => ['API'], 5 => ['SPF', 'DKIM', 'DMARC'], 6 => ['API'], 7 => ['API'], 9 => ['DNS']];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            foreach ($topics as $index => $topic) {
                $this->assertSame(self::EXPECTED[$locale][$index], lc(array_intersect_key($topic, array_flip(self::ALL_LOCALES))), 'topic '.$index.'/'.$locale);
                foreach ($literals[$index] ?? [] as $literal) {
                    $this->assertStringContainsString($literal, $topic[$locale], 'topic '.$index.'/'.$locale.'/'.$literal);
                }
            }
        }
    }

    public function test_paths_models_limits_and_research_sources_are_unchanged(): void
    {
        $this->assertSame([
            '/vps/hourly', '/gpu', '/ai', '/transactional-email', '/hosting/linux',
            '/transactional-email', '/ai', '/gpu', '/vps/hourly', '/hosting/linux',
        ], array_column(config('ai_growth.autopilot_topics'), 'path'));
        $this->assertSame(25_000_000, config('ai_growth.max_asset_bytes'));
        $this->assertSame([
            'api.deepinfra.com', 'inference.deepinfra.com', 'storage.googleapis.com', 'generativelanguage.googleapis.com',
        ], config('ai_growth.media_hosts'));
        $this->assertSame([
            'di-qwenqwen3-235b-a22b-instruct-2507-12d7a45f0c',
            'di-googlegemini-25-flash-cd62f9d5ea',
        ], config('ai_growth.autopilot_text_models'));
        $this->assertSame(['di-black-forest-labsflux-1-schnell-9979f6c653'], config('ai_growth.autopilot_image_models'));
        $this->assertSame([
            'Google AI releases' => 'https://ai.google.dev/gemini-api/docs/changelog',
            'Cloudflare updates' => 'https://blog.cloudflare.com/',
            'ServerNet products' => 'https://servernet.cloud/',
        ], config('ai_growth.research_sources'));
    }

    public function test_unpublished_locales_do_not_enter_the_paid_autopilot_queue(): void
    {
        $available = new ReflectionMethod(GrowthAutopilot::class, 'availableTopics');
        $topics = $available->invoke(app(GrowthAutopilot::class));

        $this->assertCount(30, $topics);
        $this->assertSame(['fa' => 10, 'en' => 10, 'tr' => 10], array_count_values(array_column($topics, 'locale')));
        foreach ($topics as $topic) {
            $prefix = $topic['locale'] === 'fa' ? '' : '/'.$topic['locale'];
            $this->assertStringStartsWith('https://servernet.cloud'.$prefix.'/', $topic['url']);
        }
        foreach (self::NEW_LOCALES as $locale) {
            $this->assertNotContains($locale, array_column($topics, 'locale'));
        }
    }
}
