<?php

namespace App\Console\Commands;

use App\Services\ArazOrg\{Board,Desk,Director,Roster};
use Illuminate\Console\Command;

final class ArazOrganization extends Command
{
    protected $signature='araz:organization {operation=tick : tick, start, pause, status or router-verified}
        {--incident= : Exact credit incident timestamp after operator verification}';
    protected $description='Supervise the eight private ServerNet managers. No customer-facing execution.';

    public function handle(Board $board,Director $director): int
    {
        $op=$this->argument('operation');
        if ($op!=='router-verified' && $this->option('incident')!==null) return self::INVALID;
        if ($op==='router-verified') {
            // Acknowledge one independently verified incident only. This never
            // releases unknown jobs, probes the provider or sends a prompt.
            $incident=$this->option('incident');
            if (!is_string($incident) || !ctype_digit($incident)) return self::INVALID;
            $ok=$board->transact(function (&$s) use ($incident) {
                if ((string)Director::creditIncident($s)!==$incident) return false;
                $s['router_credit_verified']=(int)$incident;
                $s['router_verified_at']=now()->timestamp;
                return true;
            });
            return $ok?self::SUCCESS:self::FAILURE;
        }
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
            $until=$started+50_000_000_000;
            $steps=0;
            $file=$board->dir.'/state.json';
            while ($steps<5 && hrtime(true)<$until) {
                clearstatcache(true,$file);
                $inode=@fileinode($file);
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
                // Watch for the first message too. Board commits use atomic rename.
                // Re-read periodically even if the filesystem reused an inode.
                // Never hold a lock, poll an API or call a model while waiting.
                unset($s);
                for ($i=0;$i<6 && hrtime(true)<$until;++$i) {
                    usleep(1500000);
                    clearstatcache(true,$file);
                    if ($inode===false || @fileinode($file)!==$inode) break;
                }
            }
            // If the last specialist completed near cutoff, admit only that
            // thread's ready summary. No new chat, revision or periodic job.
            $summary=$director->finishChat();
            if ($summary!=='idle') $this->line($summary);
            return $failed || in_array($summary,['unknown','blocked'],true)?self::FAILURE:self::SUCCESS;
        }
        if (in_array($op,['start','pause'],true)) $board->transact(fn(&$s)=>Board::edit($s,['action'=>$op]));
        elseif ($op!=='status') return self::INVALID;
        $s=$board->read();
        $this->line(json_encode(['active'=>$s['active'],'managers'=>array_keys(array_filter(Roster::roles(),fn($r)=>Board::enabled($s,$r),ARRAY_FILTER_USE_KEY)),
            'last_tick'=>$s['last_tick']??null,'sources'=>$s['sources']??[],'last_sync'=>$s['last_sync']??null,
            'gateway'=>Desk::gateway($s),
            'states'=>array_count_values(array_column($s['jobs'],'state')),'brain'=>array_count_values(array_column($s['jobs'],'brain'))],JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
