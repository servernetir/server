<?php

namespace App\Console\Commands;

use App\Services\ArazOrg\{Board,Director,Roster};
use Illuminate\Console\Command;

final class ArazOrganization extends Command
{
    protected $signature='araz:organization {operation=tick : tick, start, pause or status}';
    protected $description='Supervise the eight private ServerNet managers. No customer-facing execution.';

    public function handle(Board $board,Director $director): int
    {
        $op=$this->argument('operation');
        if ($op==='tick') {
            $started=hrtime(true);
            $status=$director->tick();
            $this->line($status);
            $failed=in_array($status,['unknown','blocked'],true);
            if (!app()->environment('production') || in_array($status,['paused','busy','unknown'],true)) {
                return $failed?self::FAILURE:self::SUCCESS;
            }
            // One ordinary scheduled step first. Advance only owner conversations in the
            // remaining window, with the same worker lock, caps and provider receipts.
            $until=$started+45_000_000_000;
            $steps=0;
            while ($steps<5 && hrtime(true)<$until) {
                $s=$board->read();
                if (empty($s['active'])) break;
                if (Director::hasChat($s)) {
                    $next=$director->chatStep();
                    ++$steps;
                    $this->line($next);
                    if (in_array($next,['unknown','blocked'],true)) $failed=true;
                    if (in_array($next,['idle','unknown','busy','paused'],true)) break;
                    continue;
                }
                // During a recent conversation, watch the atomic state file for a reply.
                // No lock held during sleep and no model calls, writes or web requests while waiting.
                $recent=false;
                foreach ($s['jobs'] as $j) {
                    if (!empty($j['chat']) && max($j['at'],$j['finished']??0)>time()-600) {
                        $recent=true;
                        break;
                    }
                }
                if (!$recent) break;
                unset($s);
                usleep(2500000);
            }
            return $failed?self::FAILURE:self::SUCCESS;
        }
        if (in_array($op,['start','pause'],true)) $board->transact(fn(&$s)=>Board::edit($s,['action'=>$op]));
        elseif ($op!=='status') return self::INVALID;
        $s=$board->read();
        $this->line(json_encode(['active'=>$s['active'],'managers'=>array_keys(array_filter(Roster::roles(),fn($r)=>Board::enabled($s,$r),ARRAY_FILTER_USE_KEY)),
            'last_tick'=>$s['last_tick']??null,'sources'=>$s['sources']??[],'last_sync'=>$s['last_sync']??null,
            'states'=>array_count_values(array_column($s['jobs'],'state')),'brain'=>array_count_values(array_column($s['jobs'],'brain'))],JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
