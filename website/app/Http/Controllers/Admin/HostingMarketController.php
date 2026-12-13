<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\HostingMarket\MarketReports;
use App\Services\HostingMarket\MarketSources;
use Illuminate\Http\Request;

class HostingMarketController extends Controller
{
    private function selection(Request $request, MarketReports $reports): array
    {
        $id = $request->query('report', $reports->state()['last']);
        abort_if($id !== null && !is_string($id),404);
        return $reports->find($id);
    }

    public function index(Request $request, MarketReports $reports)
    {
        $report = $this->selection($request,$reports);
        $state = $reports->state();
        $history = $reports->history();
        $previous = [];
        foreach ($history as $id) {
            if ($report && substr($id,0,8) < substr($report['id'],0,8)) {
                $previous = $reports->find($id);
                break;
            }
        }
        $next = $reports->anchor()->addWeek();
        return response()->view('admin.hosting-market', compact('state','history','report','previous','next'))
            ->header('Cache-Control','private, no-store');
    }

    public function collect(MarketReports $reports)
    {
        return redirect('/admin/products/market')->with('ok',__('market.'.($reports->queue() ? 'queuedMsg':'busyMsg')));
    }

    public function export(Request $request, MarketReports $reports)
    {
        $report = $this->selection($request,$reports);
        abort_unless($report,404);
        return response()->streamDownload(static function () use ($report) {
            $out = fopen('php://output','wb');
            fwrite($out,"\xEF\xBB\xBF");
            $pages = MarketSources::pages();
            $write = static function ($fields) use ($out) {
                $safe = array_map(fn($v)=>is_string($v) && preg_match('/^[\s\p{C}]*[=+@\-]/u',$v) ? "'".$v : $v, $fields);
                fputcsv($out,$safe,',','"','');
            };
            $write(['observed_at','slug','plan','GB','our_monthly_IRT','our_annual_IRT','brand_median_IRT','brand_count','direct_count','status','directory_median_IRT','brand','monthly_IRT','source_date','source','details']);
            foreach ($report['rows'] as $row) {
                foreach ($row['offers'] ?: [''=>null] as $seller=>$v) {
                    $write([date('c',$report['time']),$row['slug'],$row['name'],$row['gb'],$row['own'],$row['annual'],$row['median'],
                        $row['count'],$row['direct'],$row['status'],$row['public_median'],MarketSources::BRANDS[$seller]??'',
                        $v['price']??'',isset($v['at'])?date('c',$v['at']):'',$pages[$v['source']??'']??'',$v['detail']??'']);
                }
            }
            fclose($out);
        },'hosting-market-'.$report['id'].'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
