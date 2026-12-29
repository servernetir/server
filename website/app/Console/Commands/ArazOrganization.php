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
            $status=$director->tick();
            $this->line($status);
            return in_array($status,['unknown','blocked'],true)?self::FAILURE:self::SUCCESS;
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
