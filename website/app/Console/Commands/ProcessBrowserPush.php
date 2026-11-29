<?php

namespace App\Console\Commands;

use App\Services\Notify\BrowserPush\BrowserPushConfig;
use App\Services\Notify\BrowserPush\BrowserPushOutbox;
use App\Services\Notify\BrowserPush\BrowserPushWorker;
use Illuminate\Console\Command;

class ProcessBrowserPush extends Command
{
    protected $signature = 'browser-push:work {--limit=10} {--status : Report aggregate queue state without sending}';

    protected $description = 'Process opt-in support browser notifications';

    public function handle(BrowserPushWorker $worker): int
    {
        try {
            if ($this->option('status')) {
                if (! BrowserPushConfig::installed()) {
                    $this->info('Browser push schema is not installed.');

                    return self::SUCCESS;
                }
                $this->line(json_encode($worker->summary(), JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }
            if (! BrowserPushConfig::ready()) {
                $this->info('Browser push is paused or not configured.');

                return self::SUCCESS;
            }
            $this->line(json_encode($worker->run((int) $this->option('limit')), JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (\Throwable) {
            BrowserPushOutbox::note('browser_push_worker_failed');
            $this->error('Browser push worker failed. See sanitized error tracking.');

            return self::FAILURE;
        }
    }
}
