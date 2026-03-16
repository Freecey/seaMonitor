<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Monitor;
use App\Models\MonitorGroupMembershipHistory;

final class MonitorObserver
{
    public function created(Monitor $monitor): void
    {
        if ($monitor->monitor_group_id === null) {
            return;
        }

        $group = $monitor->monitorGroup;
        MonitorGroupMembershipHistory::create([
            'monitor_id' => $monitor->id,
            'monitor_group_id' => $monitor->monitor_group_id,
            'group_name' => $group?->name,
            'joined_at' => now(),
            'left_at' => null,
        ]);
    }

    public function updating(Monitor $monitor): void
    {
        if (! $monitor->isDirty('monitor_group_id')) {
            return;
        }

        $oldGroupId = $monitor->getOriginal('monitor_group_id');
        $newGroupId = $monitor->monitor_group_id;

        if ($oldGroupId !== null) {
            MonitorGroupMembershipHistory::query()
                ->where('monitor_id', $monitor->id)
                ->where('monitor_group_id', $oldGroupId)
                ->whereNull('left_at')
                ->update(['left_at' => now()]);
        }

        if ($newGroupId !== null) {
            $group = $monitor->monitorGroup;
            MonitorGroupMembershipHistory::create([
                'monitor_id' => $monitor->id,
                'monitor_group_id' => $newGroupId,
                'group_name' => $group?->name,
                'joined_at' => now(),
                'left_at' => null,
            ]);
        }
    }
}
