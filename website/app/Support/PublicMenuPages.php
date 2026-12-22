<?php

namespace App\Support;

use App\Http\Controllers\CareersController;
use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PartsShopController;
use App\Http\Controllers\ServerShopController;
use App\Http\Controllers\SolutionController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\TransactionalEmailController;
use App\Http\Controllers\WebToolsController;
use Illuminate\View\View;

/** Explicit public landing pages. Forms keep the original action and authorization rules. */
final class PublicMenuPages
{
    public static function iranGuide(string $category, string $slug): View
    {
        $locale = app()->getLocale();
        $copy = [
            'en' => ['Iran VPS', 'Dedicated server in Iran', 'Iran infrastructure servers', 'For local web services, measure latency from users’ networks and size memory for peak connections. Check the disk and backup policy before migrating.', 'For databases and sustained loads, compare physical cores, ECC memory and usable capacity after RAID. Confirm out-of-band access before deployment.', 'For multi-server systems, map public and private traffic separately. Define failover, backup locations and recovery time before selecting hardware.', 'Availability and eligibility', 'Iran plans depend on account eligibility and capacity. Contact support with your requirements before transferring data. This guide does not reserve a server.'],
            'tr' => ['İran VPS', 'İran’da fiziksel sunucu', 'İran altyapı sunucuları', 'Yerel web hizmetleri için kullanıcı ağlarından gecikmeyi ölçün. Belleği yoğun saatlere göre seçin ve taşıma öncesinde disk ve yedekleme koşullarını kontrol edin.', 'Veritabanları için fiziksel çekirdekleri, ECC belleği ve RAID sonrası kullanılabilir alanı karşılaştırın. Uzaktan yönetim erişimini doğrulayın.', 'Birden fazla sunucuda özel ve genel ağ trafiğini ayrı planlayın. Yedeklilik, yedek konumu ve kurtarma süresini önceden belirleyin.', 'Kapasite ve uygunluk', 'İran planları hesap uygunluğuna ve kapasiteye bağlıdır. Taşımadan önce ihtiyaçlarınızı desteğe bildirin. Bu rehber sunucu ayırmaz.'],
            'fr' => ['VPS en Iran', 'Serveur dédié en Iran', 'Infrastructure serveur en Iran', 'Mesurez la latence depuis les réseaux locaux et prévoyez la mémoire nécessaire aux pics de connexions. Vérifiez le stockage et les sauvegardes avant la migration.', 'Pour les bases de données, comparez les cœurs physiques, la mémoire ECC et la capacité utile après RAID. Vérifiez les accès de gestion à distance.', 'Pour plusieurs serveurs, séparez les flux privés et publics. Définissez la relève, le lieu des sauvegardes et le délai de reprise avant de choisir le matériel.', 'Disponibilité et conditions', 'Les offres en Iran dépendent de votre éligibilité et des capacités disponibles. Contactez le support avant la migration. Ce guide ne réserve aucun serveur.'],
            'ru' => ['VPS в Иране', 'Выделенный сервер в Иране', 'Серверная инфраструктура в Иране', 'Измерьте задержку из сетей пользователей и рассчитайте память для пикового числа подключений. До переноса уточните параметры дисков и резервного копирования.', 'Для баз данных сравните физические ядра, память ECC и полезный объём после настройки RAID. Уточните условия удалённого управления.', 'Для нескольких серверов разделите частный и публичный трафик. Определите схему переключения при отказе, место хранения копий и срок восстановления.', 'Доступность и условия', 'Доступ зависит от условий для вашего аккаунта и наличия ресурсов. До переноса уточните требования у поддержки. Просмотр страницы не резервирует сервер.'],
            'az' => ['İranda VPS', 'İranda fiziki server', 'İranda server infrastrukturu', 'Yerli istifadəçi şəbəkələrindən gecikməni ölçün və pik bağlantı sayına uyğun yaddaş seçin. Köçürmədən əvvəl disk və ehtiyat nüsxə şərtlərini yoxlayın.', 'Verilənlər bazaları üçün fiziki nüvələri, ECC yaddaşını və RAID qurulduqdan sonra istifadə olunan tutumu müqayisə edin. Uzaqdan idarəetmə imkanlarını yoxlayın.', 'Bir neçə server üçün özəl və açıq trafiki ayırın. Avadanlıq seçməzdən əvvəl nasazlıq zamanı keçidi, ehtiyat nüsxələrin yerini və bərpa müddətini planlaşdırın.', 'Mövcudluq və şərtlər', 'İran planları hesabın uyğunluğundan və mövcud resurslardan asılıdır. Köçürmədən əvvəl dəstəklə danışın. Bu səhifə server ayırmır.'],
            'ar' => ['خادم افتراضي في إيران', 'خادم مخصص في إيران', 'البنية التحتية للخوادم في إيران', 'قس زمن الاستجابة من شبكات المستخدمين المحليين وحدد الذاكرة اللازمة لذروة الاتصالات. راجع سعة القرص وسياسة النسخ الاحتياطي قبل النقل.', 'لقواعد البيانات قارن الأنوية الفعلية وذاكرة ECC والسعة المتاحة بعد إعداد RAID. تحقق من إمكانية الإدارة عن بعد قبل التشغيل.', 'افصل حركة الشبكة الخاصة عن العامة عند استخدام عدة خوادم. حدد آلية التحويل عند الأعطال وموقع النسخ الاحتياطية وزمن الاستعادة قبل اختيار العتاد.', 'التوافر وشروط الاستفادة', 'تعتمد خطط إيران على أهلية الحساب والسعة المتاحة. تواصل مع الدعم قبل نقل البيانات. عرض هذا الدليل لا يحجز خادمًا.'],
        ][$locale];
        $index = $category === 'vps' ? 0 : ($slug === 'iran' ? 1 : 2);
        $page = ['icon'=>'server', $locale=>['tag'=>$copy[$index], 'h1a'=>$copy[$index], 'h1b'=>'', 'lead'=>$copy[$index+3]],
            'sections'=>[[$locale=>['t'=>$copy[6],'b'=>$copy[7]]]]];
        return view('pages.content', compact('slug','page'));
    }

    public static function definitions(): array
    {
        static $pages = [];
        if ($pages !== []) {
            return $pages;
        }
        $pages = [
            'status' => ['/status', 'status', []],
            'sla' => ['/sla', 'sla', []],
            'abuse' => ['/abuse', 'abuse', []],
            'badge' => ['/badge', 'badge', []],
            'identitydocs' => ['/identity-api/docs', 'identity.docs', []],
            'identityterms' => ['/identity-api/terms', 'identity.terms', []],
            'communityshow' => ['/cloud/community', 'community.show', []],
            'privacy' => ['/privacy', 'privacy', []],
            'terms' => ['/terms', 'terms', []],
            'aup' => ['/aup', 'aup', []],
            'speed' => ['/speed', 'speed', []],
            'official' => ['/official-channels', 'official', []],
            'webdesign' => ['/webdesign', 'webdesign', []],
            'developers' => ['/developers', 'developers', []],
            'developerstunnel' => ['/developers/tunnel', 'developers.tunnel', []],
            'aimodels' => ['/ai/models','ai.models',[]],
            'aicompare' => ['/ai/compare','ai.compare',[]],
            'aidocs' => ['/ai/docs','ai.docs',[]],
            'aistudio' => ['/ai/studio','ai.studio',[]],
            'careers' => ['/careers', 'careers', []],
            'about' => ['/about', 'about', []],
            'platformdocs' => ['/developers/platform', 'developers.platform', []],
            'dnslookup' => ['/dns-lookup', 'hub.dns', []],
            'networkscan' => ['/network-scan', 'hub.network', []],
            'webtools' => ['/webtools', 'webtools.index', []],
            'transfer' => ['/domains/transfer', 'domain.transfer.page', []],
            'identity' => ['/identity-api', 'identity.home', []],
            'planner' => ['/parts/planner', 'parts.planner', []],
            'readingblog' => ['/blog', 'blog.index', []],
            'readingdocs' => ['/docs', 'docs.index', []],
            'readinghub' => ['/knowledge', 'knowledge', []],
            'servershome' => ['/servers', 'servers.index', []],
            'dl380gen9' => ['/servers/hpe-proliant-dl380-gen9', 'servers.show', ['slug' => 'hpe-proliant-dl380-gen9']],
            'dl380gen10' => ['/servers/hpe-proliant-dl380-gen10', 'servers.show', ['slug' => 'hpe-proliant-dl380-gen10']],
            'partshome' => ['/parts', 'parts.index', []],
            'domains' => ['/domains', 'domain.search', []],
            'solutions' => ['/solutions', 'solutions.index', []],
            'transactionalemail' => ['/transactional-email', 'email.transactional', []],
        ];
        foreach ([['vps','iran'],['dedicated','iran'],['dedicated','iran-infrastructure']] as [$category,$slug]) {
            $pages[InternationalMarket::productKey('guide'.$category,$slug)] = ['/'.$category.'/'.$slug, 'catalog',compact('category','slug')];
        }
        $pages['urmiahub'] = ['/urmia','urmia.hub',[]];
        foreach (['pages'=>['page',''], 'cities'=>['city','cities/']] as $group=>[$kind,$prefix]) {
            foreach (array_keys(config('urmia.'.$group, [])) as $slug) {
                $pages[InternationalMarket::productKey('urmia'.$kind,$slug)] = ['/urmia/'.$prefix.$slug,'urmia.'.$kind,compact('slug')];
            }
        }
        foreach (array_keys(config('hardware_topics', [])) as $topic) {
            $pages[InternationalMarket::productKey('hardwaretopic', $topic)] = ['/parts/catalog/'.$topic, 'parts.topic', compact('topic')];
        }
        foreach (array_keys(\App\Models\ServerPart::CATEGORIES) as $category) {
            $pages['parts'.$category] = ['/parts/'.$category, 'parts.category', compact('category')];
        }
        foreach (['gen8', 'gen9', 'gen10', 'gen11', 'gen12'] as $gen) {
            $pages['hp'.$gen] = ['/servers/hp/'.$gen, 'servers.generation', compact('gen')];
        }
        foreach (['ip', 'whois', 'seo', 'meet', 'app-builder', 'domain-ideas', 'speedtest'] as $slug) {
            $pages[InternationalMarket::productKey('tool', $slug)] = ['/tools/'.$slug, 'tools', compact('slug')];
        }
        foreach (config('webtools.categories', []) as $category) {
            foreach ($category['tools'] ?? [] as $slug => $tool) {
                if (!isset($pages[$slug]) && is_file(resource_path('views/webtools/'.$slug.'.blade.php'))) {
                    $pages[$slug] = ['/webtools/'.$slug, 'webtools', compact('slug')];
                }
            }
        }
        foreach (array_keys(config('lookup-record-copy', [])) as $type) {
            $pages[InternationalMarket::productKey('lookup', $type)] = ['/lookup/'.$type, 'lookup', compact('type')];
        }
        foreach (['remote', 'web-design', 'seo-services', 'cloud-phone', 'bpmn-designer', 'ai-agents', 'bpmn-erp', 'infrastructure', 'managed'] as $slug) {
            $pages[InternationalMarket::productKey('solution', $slug)] = ['/solutions/'.$slug, 'solution', compact('slug')];
        }
        foreach ($pages as $id => [$path, $route, $params]) {
            $pages[$id] = ['path' => $path, 'catalog' => 'en.'.$route, 'params' => $params];
        }

        return $pages;
    }

    private static function platformReady(string $locale): bool
    {
        $copy = trans()->get('customer-api', [], $locale, false);
        $reference = trans()->get('customer-api', [], 'en', false);
        if (! is_array($copy) || ! is_array($reference) || ! isset($reference['poll_comment'])) {
            return false;
        }
        foreach ($reference as $key => $value) {
            if (! is_string($copy[$key] ?? null) || trim($copy[$key]) === '') {
                return false;
            }
        }

        return $copy['title'] !== $reference['title'] && $copy['intro'] !== $reference['intro'];
    }

    public static function ready(string $id, string $locale): bool
    {
        $definition = self::definitions()[$id];
        $params = $definition['params'];

        return match ($definition['catalog']) {
            'en.urmia.hub' => filled(config('urmia_i18n.hub.title.'.$locale)),
            'en.urmia.page' => filled(config('urmia_i18n.pages.'.$params['slug'].'.title.'.$locale)),
            'en.urmia.city' => filled(config('urmia_i18n.city_names.'.$params['slug'].'.'.$locale)),
            'en.catalog' => in_array($locale, InternationalMarket::PILOT_LOCALES, true),
            'en.status' => trans()->hasForLocale('ui.status_title', $locale),
            'en.sla' => trans()->hasForLocale('ui.sla_title', $locale),
            'en.abuse' => trans()->hasForLocale('ui.ab_title', $locale),
            'en.badge' => trans()->hasForLocale('ui.bdg_meta_t', $locale),
            'en.identity.docs' => trans()->hasForLocale('identity.docs_intro', $locale),
            'en.identity.terms' => trans()->hasForLocale('identity.terms_privacy_title', $locale),
            'en.community.show' => trans()->hasForLocale('community_page.meta_title', $locale),
            'en.privacy' => filled(config('pages.privacy.'.$locale)),
            'en.terms' => filled(config('pages.terms.'.$locale)),
            'en.aup' => filled(config('pages.aup.'.$locale)),
            'en.speed' => filled(config('pages.speed.'.$locale)),
            'en.official' => filled(config('pages.official-channels.'.$locale)),
            'en.webdesign' => filled(config('webdesign.city.'.$locale)),
            'en.developers' => filled((require resource_path('content/developers.php'))['title'][$locale] ?? null),
            'en.developers.tunnel' => filled((require resource_path('content/developers-tunnel.php'))['title'][$locale] ?? null),
            'en.ai.models' => trans()->hasForLocale('ai.models_title', $locale) && trans()->hasForLocale('ai.category_guides', $locale),
            'en.ai.compare' => trans()->hasForLocale('ai_experience.compare_title', $locale),
            'en.ai.docs' => trans()->hasForLocale('ai.docs_desc', $locale),
            'en.ai.studio' => trans()->hasForLocale('studio_landing.meta_title', $locale) && app(\App\Services\Studio\StudioAuthorization::class)->configured(),
            'en.careers' => self::careersReady($locale),
            'en.about' => self::aboutPage($locale) !== null,
            'en.developers.platform' => self::platformReady($locale),
            'en.blog.index', 'en.docs.index', 'en.knowledge' => filled(config('menu-reading.'.$locale.'.groups.blog')) && filled(config('menu-reading.'.$locale.'.groups.docs')),
            'en.servers.index' => trans()->hasForLocale('shop_seo.servers_hub_title', $locale),
            'en.servers.show' => filled(config('menu-hardware.copy.'.$params['slug'].'.'.$locale.'.hero_d')),
            'en.parts.index' => trans()->hasForLocale('shop_seo.parts_hub_h1', $locale),
            'en.parts.planner' => trans()->hasForLocale('equipment.planner_title', $locale),
            'en.parts.topic' => filled(config('hardware_topics.'.$params['topic'].'.title.'.$locale))
                && filled(config('hardware_topics.'.$params['topic'].'.intro.'.$locale))
                && filled(config('hardware_topics.'.$params['topic'].'.advice.'.$locale)),
            'en.parts.category' => filled(config('parts_content.'.$params['category'].'.meta.'.$locale)),
            'en.servers.generation' => filled(config('hp_generations.'.$params['gen'].'.headline.'.$locale)),
            'en.domain.transfer.page' => trans()->hasForLocale('domain-transfer.title', $locale),
            'en.identity.home' => trans()->hasForLocale('identity.title', $locale) && trans()->hasForLocale('identity_product.eyebrow', $locale),
            'en.hub.dns' => is_array(config('toolhub.dns.'.$locale)),
            'en.hub.network' => is_array(config('toolhub.network.'.$locale)),
            'en.lookup' => is_array(config('lookup-record-copy.'.$params['type'].'.'.$locale)),
            'en.solution' => in_array($params['slug'], ['web-design', 'seo-services'], true)
                ? self::fullSolutionReady($params['slug'], $locale)
                : is_array(config('solutions.'.$params['slug'].'.'.$locale)),
            'en.solutions.index' => is_array(config('solutions.remote.'.$locale)),
            'en.webtools' => collect(config('webtools.categories', []))->contains(
                fn ($category) => filled($category['tools'][$params['slug']][$locale]['t'] ?? null)
                    && filled($category['tools'][$params['slug']][$locale]['d'] ?? null)
            ),
            'en.webtools.index' => collect(config('webtools.categories'))->isNotEmpty()
                && collect(config('webtools.categories'))->every(fn ($category) => isset($category[$locale])),
            'en.email.transactional' => trans()->hasForLocale('transactional-email.meta_title', $locale),
            'en.domain.search' => trans()->hasForLocale('ui.brand', $locale) && is_file(lang_path($locale.'/domain-discovery.php')),
            'en.tools' => self::hasGuide($params['slug'], $locale),
            default => false,
        };
    }

    private static function fullSolutionReady(string $slug, string $locale): bool
    {
        $solution = config('solutions.'.$slug);
        if (! is_array($solution) || ! is_array($solution['en'] ?? null)
            || ! is_array($solution[$locale] ?? null)) {
            return false;
        }

        $reference = \Illuminate\Support\Arr::dot($solution['en']);
        $copy = \Illuminate\Support\Arr::dot($solution[$locale]);
        if ($reference === [] || array_diff_key($reference, $copy) || array_diff_key($copy, $reference)) {
            return false;
        }

        foreach ($reference as $key => $original) {
            $value = $copy[$key];
            if (! is_string($original)) {
                if ($value !== $original) {
                    return false;
                }
                continue;
            }
            if (! is_string($value) || trim($value) === '') {
                return false;
            }
            $portable = str_ends_with($key, '.href') || str_ends_with($key, '.icon');
            if ($locale !== 'en' && ! $portable && trim($value) === trim($original)) {
                return false;
            }
        }

        return true;
    }

    private static function careersReady(string $locale): bool
    {
        $keys = [
            'ui.cr_title', 'ui.cr_meta_d', 'ui.cr_badge', 'ui.cr_h1a', 'ui.cr_h1b',
            'ui.cr_lead', 'ui.cr_see_jobs', 'ui.cr_perks_t', 'ui.cr_perks_d', 'ui.cr_open_badge',
            'ui.cr_open_t', 'ui.cr_fulltime', 'ui.cr_req', 'ui.cr_apply_this', 'ui.cr_apply_t',
            'ui.cr_apply_d', 'ui.cr_ok', 'ui.cr_busy', 'ui.cr_err', 'ui.cr_f_name',
            'ui.cr_f_email', 'ui.cr_f_phone', 'ui.cr_f_position', 'ui.cr_other', 'ui.cr_f_resume',
            'ui.cr_resume_note', 'ui.cr_f_message', 'ui.cr_submit', 'ui.cr_or_email',
        ];
        foreach ($keys as $key) {
            $value = trans()->get($key, [], $locale, false);
            if (! is_string($value) || trim($value) === '' || $value === $key
                || trim($value) === trans()->get($key, [], 'en', false)) {
                return false;
            }
        }

        $application = config('careers.application');
        if (! is_array($application) || ! self::hasCareerCopy($application, $locale)
            || substr_count($application[$locale]['label'] ?? '', ':position') !== 1) {
            return false;
        }
        foreach (['perks', 'positions'] as $group) {
            $items = config('careers.'.$group);
            if (! is_array($items) || $items === []) {
                return false;
            }
            foreach ($items as $item) {
                if (! is_array($item) || ! self::hasCareerCopy($item, $locale)) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function hasCareerCopy(array $item, string $locale): bool
    {
        if (! is_array($item['en'] ?? null) || ! is_array($item[$locale] ?? null)) {
            return false;
        }
        $source = \Illuminate\Support\Arr::dot($item['en']);
        $copy = \Illuminate\Support\Arr::dot($item[$locale]);
        if ($source === [] || array_diff_key($source, $copy) || array_diff_key($copy, $source)) {
            return false;
        }
        foreach ($source as $key => $original) {
            if (! is_string($copy[$key]) || trim($copy[$key]) === ''
                || (trim($copy[$key]) === $original && $original !== 'HTML/CSS/JavaScript')) {
                return false;
            }
        }

        return true;
    }

    private static function aboutPage(string $locale): ?array
    {
        $page = config('pages.about');
        $copy = config('menu-about.'.$locale);
        if (! is_array($page) || ! is_array($copy)) {
            return null;
        }

        $expected = ['hero' => $page['en'], 'values_title' => 'Our values'];
        foreach (['stats', 'story', 'values'] as $group) {
            $expected[$group] = array_column($page[$group], 'en');
        }
        $reference = \Illuminate\Support\Arr::dot($expected);
        $local = \Illuminate\Support\Arr::dot($copy);
        if (array_diff_key($reference, $local) || array_diff_key($local, $reference)) {
            return null;
        }
        foreach ($reference as $key => $original) {
            if (! is_string($local[$key]) || trim($local[$key]) === '' || trim($local[$key]) === $original) {
                return null;
            }
        }

        $page[$locale] = $copy['hero'];
        $page['values_title'] = $copy['values_title'];
        foreach (['stats', 'story', 'values'] as $group) {
            foreach ($page[$group] as $i => $item) {
                $page[$group][$i][$locale] = $copy[$group][$i];
            }
        }

        return $page;
    }

    private static function hasGuide(string $slug, string $locale): bool
    {
        static $guides;
        $guides ??= require resource_path('content/tools-seo.php');

        return ! isset($guides[$slug]) || ! empty($guides[$slug][$locale]['intro']);
    }

    public static function render(string $id): View
    {
        $page = self::definitions()[$id];
        $params = $page['params'];

        return match ($page['catalog']) {
            'en.urmia.hub' => app(\App\Http\Controllers\UrmiaController::class)->hub(),
            'en.urmia.page' => app(\App\Http\Controllers\UrmiaController::class)->page($params['slug']),
            'en.urmia.city' => app(\App\Http\Controllers\UrmiaController::class)->city($params['slug']),
            'en.catalog' => self::iranGuide($params['category'],$params['slug']),
            'en.status' => app(\App\Http\Controllers\SiteController::class)->status(),
            'en.sla' => view('pages.sla'),
            'en.abuse' => view('pages.abuse'),
            'en.badge' => view('pages.badge'),
            'en.identity.docs' => view('pages.identity.docs'),
            'en.identity.terms' => view('pages.identity.terms'),
            'en.community.show' => view('pages.community', ['plans' => []]),
            'en.privacy' => app(\App\Http\Controllers\SiteController::class)->page('privacy'),
            'en.terms' => app(\App\Http\Controllers\SiteController::class)->page('terms'),
            'en.aup' => app(\App\Http\Controllers\SiteController::class)->page('aup'),
            'en.speed' => app(\App\Http\Controllers\SiteController::class)->page('speed'),
            'en.official' => app(\App\Http\Controllers\SiteController::class)->page('official-channels'),
            'en.webdesign' => view('pages.webdesign'),
            'en.developers' => view('pages.developers'),
            'en.developers.tunnel' => view('pages.developers-tunnel'),
            'en.ai.models' => app(\App\Http\Controllers\AiStorefrontController::class)->models(request()),
            'en.ai.compare' => app(\App\Http\Controllers\AiStorefrontController::class)->compare(request()),
            'en.ai.docs' => app(\App\Http\Controllers\AiStorefrontController::class)->docs(),
            'en.ai.studio' => app()->call([app(\App\Http\Controllers\Ai\StudioLandingController::class), '__invoke']),
            'en.careers' => app(CareersController::class)->show(),
            'en.about' => view('pages.content', ['slug' => 'about', 'page' => self::aboutPage(app()->getLocale())]),
            'en.developers.platform' => view('pages.developers-platform'),
            'en.blog.index' => app(\App\Http\Controllers\BlogController::class)->index(request()),
            'en.docs.index', 'en.knowledge' => view('pages.menu-reading', [
                'section' => ['readingblog' => 'blog', 'readingdocs' => 'docs', 'readinghub' => 'knowledge'][$id],
                'copy' => config('menu-reading.'.app()->getLocale()),
            ]),
            'en.servers.index' => app(ServerShopController::class)->index(request()),
            'en.servers.show' => app(ServerShopController::class)->show($params['slug']),
            'en.parts.index' => app()->call([app(PartsShopController::class), 'index']),
            'en.parts.planner' => app(PartsShopController::class)->planner(),
            'en.parts.topic' => app(PartsShopController::class)->topic($params['topic']),
            'en.parts.category' => app(PartsShopController::class)->category(request(), $params['category']),
            'en.servers.generation' => app(PartsShopController::class)->generation($params['gen']),
            'en.domain.transfer.page' => view('pages.domain-transfer'),
            'en.hub.dns' => app(LookupController::class)->hub('dns', request()),
            'en.hub.network' => app(LookupController::class)->hub('network', request()),
            'en.lookup' => app(LookupController::class)->show($params['type'], request()),
            'en.solution' => app(SolutionController::class)->show($params['slug']),
            'en.solutions.index' => app(SolutionController::class)->index(),
            'en.webtools' => app(WebToolsController::class)->show($params['slug']),
            'en.webtools.index' => app(WebToolsController::class)->index(),
            'en.email.transactional' => app()->call([app(TransactionalEmailController::class), 'show']),
            'en.domain.search' => app(DomainSearchController::class)->page(),
            'en.tools' => app(ToolController::class)->show($params['slug'], request()),
        };
    }

    public static function alternates(): array
    {
        $route = request()->route();
        if (! $route) {
            return [];
        }
        $name = preg_replace('/^(en|tr)\./', '', (string) $route->getName());
        $params = array_intersect_key($route->parameters(), array_flip($route->parameterNames()));
        foreach (self::definitions() as $id => $page) {
            if ($page['catalog'] === 'en.'.$name && $page['params'] === $params
                && InternationalMarket::sharedPageLocales($id) !== []) {
                return InternationalMarket::sharedPageAlternateUrls($id);
            }
        }

        return [];
    }
}
