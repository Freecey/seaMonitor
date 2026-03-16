<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\MonitorCheckRunnerInterface;
use App\Models\Monitor;
use Illuminate\Console\Command;

final class DispatchMonitorChecksCommand extends Command
{
    protected $signature = 'monitors:dispatch-checks';

    protected $description = 'Dispatch check jobs for monitors due to be checked';

    public function handle(MonitorCheckRunnerInterface $runner): int
    {
        $monitors = Monitor::query()
            ->where('next_check_at', '<=', now())
            ->orWhereNull('next_check_at')
            ->orderBy('next_check_at')
            ->get();

        if ($monitors->isEmpty()) {
            $this->info('No monitors due for check.');

            return self::SUCCESS;
        }

        $runner->dispatchBatch($monitors);
        $this->info("Dispatched {$monitors->count()} monitor check(s).");

        return self::SUCCESS;
    }
}
