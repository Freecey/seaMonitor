<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MonitorGroup;
use App\Models\MonitorGroupSnapshot;
use Illuminate\Console\Command;

final class RecordGroupSnapshotsCommand extends Command
{
    protected $signature = 'monitors:record-group-snapshots';

    protected $description = 'Enregistre un snapshot du statut de chaque groupe (pour historique uptime)';

    public function handle(): int
    {
        $groups = MonitorGroup::query()
            ->whereHas('monitors')
            ->get();

        $now = now();
        $recorded = 0;

        foreach ($groups as $group) {
            $status = $group->getStatus();
            $counts = $group->getStatusCounts();

            MonitorGroupSnapshot::create([
                'monitor_group_id' => $group->id,
                'status' => $status,
                'up_count' => $counts['up'],
                'down_count' => $counts['down'],
                'unknown_count' => $counts['unknown'],
                'recorded_at' => $now,
            ]);
            $recorded++;
        }

        if ($recorded > 0) {
            $this->info("Recorded {$recorded} group snapshot(s).");
        }

        return self::SUCCESS;
    }
}
