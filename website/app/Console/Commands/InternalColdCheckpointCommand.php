<?php

namespace App\Console\Commands;

use App\Services\Cloud\InternalColdCheckpoint;
use Illuminate\Console\Command;

final class InternalColdCheckpointCommand extends Command
{
    protected $signature = 'cloud:internal-cold-checkpoint {operation} {--submit : Request a single backup from an already-off source}';

    protected $description = 'Observe or submit an explicitly scoped internal Hetzner backup; no shutdown, restore, or cutover';

    public function handle(InternalColdCheckpoint $checkpoint): int
    {
        try {
            $operation = (string) $this->argument('operation');
            $result = $this->option('submit') ? $checkpoint->submit($operation) : $checkpoint->observe($operation);
            $this->line(json_encode($result, JSON_THROW_ON_ERROR));

            return in_array($result['state'], ['submitted', 'pending', 'available'], true) ? self::SUCCESS : self::FAILURE;
        } catch (\Throwable) {
            $this->error('internal_checkpoint_unavailable');

            return self::FAILURE;
        }
    }
}
