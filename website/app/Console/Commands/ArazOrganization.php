<?php

namespace App\Console\Commands;

use App\Services\ArazOrg\{Board,Desk,Director,Roster};
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

final class ArazOrganization extends Command
{
    protected $signature='araz:organization {operation=tick : tick, start, pause, status or router-verified}
        {--incident= : Exact credit incident timestamp after operator verification}
        {--until= : Internal monotonic deadline for the second worker}';
    protected $description='Supervise the eight private ServerNet managers. No customer-facing execution.';

    public function handle(Board $board,Director $director): int
    {
        $op=$this->argument('operation');
        if ($op!=='assist' && $this->option('until')!==null) return self::INVALID;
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
        if ($op==='tick' || $op==='assist') {
            $started=hrtime(true);
            $until=$started+50_000_000_000;
            $peer=null;
            $assistant=$op==='assist';
            $failed=false;
            if ($assistant) {
                $limit=$this->option('until');
                if (!app()->environment('production') || PHP_SAPI!=='cli' || !is_string($limit)
                    || !ctype_digit($limit) || (int)$limit>$until) return self::INVALID;
                $until=(int)$limit;
                if ($until<=$started) return self::SUCCESS;
                $director->asAssistant();
            } else {
                if (app()->environment('production') && PHP_SAPI==='cli' && function_exists('proc_open')) {
                    $director->onFirstClaim(function () use (&$peer,$until) {
                        if (hrtime(true)+300_000_000>=$until) return;
                        // Fixed local command. Neither prompts nor job IDs are command arguments.
                        $child=new Process([PHP_BINARY,base_path('artisan'),'araz:organization','assist',
                            '--until='.$until,'--no-interaction','--no-ansi'],base_path());
                        $child->setTimeout(null);
                        $child->disableOutput();
                        $child->start();
                        $peer=$child;
                    });
                }
                $status=$director->tick();
                $this->line($status);
                $failed=in_array($status,['unknown','blocked'],true);
                if (!app()->environment('production') || in_array($status,['paused','busy','unknown'],true)) {
                    if ($peer) $peer->wait();
                    return $failed?self::FAILURE:self::SUCCESS;
                }
            }
            // Share the existing five extra admissions between two workers. An
            // idle scheduler never starts a second PHP process or queries a model.
            $steps=0;
            $file=$board->dir.'/state.json';
            while ($steps<($assistant?2:($peer?3:5)) && hrtime(true)<$until) {
                clearstatcache(true,$file);
                $inode=@fileinode($file);
                $s=$board->read();
                if (empty($s['active'])) break;
                if ($director->ready($s)) {
                    $next=$director->chatStep();
                    if ($next!=='idle') {
                        ++$steps;
                        $this->line($next);
                        if (in_array($next,['unknown','blocked'],true)) $failed=true;
                        if (in_array($next,['unknown','busy','paused'],true)) break;
                        continue;
                    }
                }
                // Watch for the first message too. Board commits use atomic rename.
                // Re-read periodically even if the filesystem reused an inode.
                // Never hold a lock, poll an API or call a model while waiting.
                unset($s);
                for ($i=0;$i<6 && hrtime(true)<$until;++$i) {
                    usleep(900000);
                    clearstatcache(true,$file);
                    if ($inode===false || @fileinode($file)!==$inode) break;
                }
            }
            // If the last specialist completed near cutoff, admit only that
            // thread's ready summary. No new chat, revision or periodic job.
            $summary=$director->finishChat();
            if ($summary!=='idle') $this->line($summary);
            // Never interrupt a peer in the middle of inference.
            if ($peer && $peer->wait()!==0) $failed=true;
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
