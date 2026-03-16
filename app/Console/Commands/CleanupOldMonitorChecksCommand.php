<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MonitorCheck;
use App\Models\MonitorGroupSnapshot;
use Illuminate\Console\Command;

final class CleanupOldMonitorChecksCommand extends Command
{
    protected $signature = 'monitors:cleanup-checks';

    protected $description = 'Delete monitor_checks and group snapshots older than retention period';

    public function handle(): int
    {
        $months = config('monitor.retention_months', 6);
        $before = now()->subMonths($months);

        $deletedChecks = MonitorCheck::query()->where('checked_at', '<', $before)->delete();
        $this->info("Deleted {$deletedChecks} old check(s) (older than {$months} months).");

        $deletedSnapshots = MonitorGroupSnapshot::query()->where('recorded_at', '<', $before)->delete();
        $this->info("Deleted {$deletedSnapshots} old group snapshot(s) (older than {$months} months).");

        return self::SUCCESS;
    }
}
