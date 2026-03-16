<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $monitors = DB::table('monitors')
            ->whereNotNull('monitor_group_id')
            ->select('id', 'monitor_group_id', 'updated_at')
            ->get();

        $groupNames = DB::table('monitor_groups')
            ->whereIn('id', $monitors->pluck('monitor_group_id')->unique()->filter())
            ->pluck('name', 'id');

        foreach ($monitors as $m) {
            $exists = DB::table('monitor_group_membership_history')
                ->where('monitor_id', $m->id)
                ->where('monitor_group_id', $m->monitor_group_id)
                ->whereNull('left_at')
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('monitor_group_membership_history')->insert([
                'monitor_id' => $m->id,
                'monitor_group_id' => $m->monitor_group_id,
                'group_name' => $groupNames[$m->monitor_group_id] ?? null,
                'joined_at' => $m->updated_at ?? now(),
                'left_at' => null,
            ]);
        }
    }

    public function down(): void
    {
        // Optionnel : supprimer les lignes dont joined_at = left_at (backfill) serait plus complexe
        // On ne supprime rien pour garder l’historique.
    }
};
