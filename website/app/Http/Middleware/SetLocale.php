<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'fa'): Response
    {
        app()->setLocale($locale);
        if (in_array($locale, ['en','tr','ru','az','fr','ar'], true)) {
            $channel = [
                'en'=>'International SMS and WhatsApp verification',
                'tr'=>'SMS ve WhatsApp ile uluslararası doğrulama',
                'az'=>'SMS və WhatsApp ilə beynəlxalq təsdiq',
                'ru'=>'Международные коды по SMS и WhatsApp',
                'fr'=>'Vérification internationale par SMS et WhatsApp',
                'ar'=>'تحقق دولي عبر الرسائل النصية وواتساب',
            ][$locale];
            foreach (config('servernet.services_menu',[]) as $index=>$item) {
                if (($item['route'][0] ?? null)==='identity.home') {
                    config(["servernet.services_menu.$index.$locale"=>['t'=>'ServerNet Verify','d'=>$channel]]);
                }
            }
            // Load both groups first so addLines does not hide unrelated translations.
            trans()->load('*','identity',$locale);
            trans()->load('*','workspace',$locale);
            trans()->addLines(['identity.menu'=>'ServerNet Verify',
                'workspace.services_identity'=>'ServerNet Verify','workspace.services_identity_note'=>$channel],$locale);
        }

        return $next($request);
    }
}
