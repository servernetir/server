<?php

namespace App\Http\Controllers\Admin;

use App\Services\Mcp\AdminAccess;
use App\Services\Radar\Ledger;
use App\Services\Radar\Pulse;
use App\Services\Radar\Observer;
use Illuminate\Http\Request;

final class RadarController
{
    public function index(Request $request)
    {
        abort_unless(AdminAccess::owner($request->user('web')),403);
        $dir = Ledger::dir();
        try { $store = Ledger::read($dir.'/snapshot.json'); }
        catch (\Throwable) { $store = []; }
        $radar = Ledger::project($store,time()) + [
            'mode'=>'live', 'notify'=>is_file($dir.'/notify') && is_file($dir.'/enabled'),
        ];
        $days=(int)$request->query('days',1);
        try{$radar['pulse']=Pulse::panel(in_array($days,[1,7,30],true)?$days:1);}catch(\Throwable){$radar['pulse']=null;}
        $response = $request->expectsJson() ? response()->json($radar) : response()->view('admin.radar',compact('radar'));
        return $response->header('Cache-Control','private, no-store, max-age=0')
            ->header('X-Robots-Tag','noindex, nofollow')->header('Vary','Accept, Cookie');
    }

    /** Write-only. A missing pinned key turns off ingestion. No browser session or API bearer. */
    public function observation(Request $request)
    {
        $dir = Ledger::dir();
        if($request->hasHeader('X-Radar-Node')){
            abort_unless($request->isSecure() && $request->isJson() && (int)$request->header('Content-Length')<=40000,400);
            return Pulse::ingest($request,$dir,$request->header('X-Radar-Node'));
        }
        $key = $dir.'/observer.pub';
        abort_unless(is_file($key) && !is_link($key),404);
        abort_unless($request->isSecure() && $request->isJson() && (int)$request->header('Content-Length')<=2048,400);
        $report = Observer::valid($request->getContent(),(string)$request->header('X-Radar-Signature'),
            trim(file_get_contents($key)), time());
        abort_unless($report,403);
        $lock = fopen($dir.'/ingress.lock','c+');
        abort_unless($lock && flock($lock,LOCK_EX),503);
        try {
            $path = $dir.'/iran.json';
            abort_unless((Ledger::read($path)['at'] ?? 0) < $report['at'],409);
            Ledger::write($path,$report);
        } finally {
            flock($lock,LOCK_UN);
            fclose($lock);
        }
        return response()->noContent()->header('Cache-Control','no-store');
    }
}
