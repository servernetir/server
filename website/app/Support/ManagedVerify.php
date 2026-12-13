<?php
namespace App\Support;

use App\Http\Middleware\ConsoleHost;
use Illuminate\Http\Request;

final class ManagedVerify
{
    public const LOCALES = ['en','tr','ru','az','fr','ar'];

    public static function supported(mixed $locale): bool
    {
        return in_array($locale, self::LOCALES, true);
    }

    public static function data(string $lang): array
    {
        abort_unless(self::supported($lang),404);
        $copy = json_decode(file_get_contents(resource_path('content/verify.json')), true, 512, JSON_THROW_ON_ERROR);
        $route = $lang === 'tr' ? 'tr.' : 'en.';
        $url = route($route.'account.ticket.new',['verify'=>$lang],false);
        return ['vc'=>$copy[$lang], 'vl'=>$lang, 'verifyLink'=>ConsoleHost::panelUrl($url)];
    }

    public static function alternatives(): array
    {
        $links = [];
        foreach (self::LOCALES as $lang) {
            $links[$lang] = ConsoleHost::siteUrl('/'.$lang.'/identity-api');
        }
        return $links;
    }

    public static function prepareTicket(Request $request): void
    {
        $v = $request->validate([
            'verify'=>['required','string','in:'.implode(',',self::LOCALES)],
            'brand'=>['required','string','max:100','not_regex:/[\r\n]/'],
            'website'=>['required','url:http,https','max:200','not_regex:/[\r\n]/'],
            'countries'=>['required','string','max:180','not_regex:/[\r\n]/'],
            'volume'=>['required','integer','min:1','max:1000000000'],
            'channel'=>['required','string','in:SMS,WhatsApp,Both'],
            'consent'=>['required','string','min:10','max:1000'],
        ]);
        $request->merge([
            'subject'=>'ServerNet Verify · '.$v['channel'].' · '.$v['verify'],
            'department'=>'sales','priority'=>'normal',
            'body'=>implode("\n",[
                'ServerNet Verify | Coverage and pricing request',
                'Language: '.$v['verify'], 'Business: '.$v['brand'], 'Website: '.$v['website'],
                'Destinations: '.$v['countries'], 'Monthly volume: '.$v['volume'],
                'Channel: '.$v['channel'], 'Use case and consent: '.$v['consent'],
            ]),
        ]);
    }
}
