<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonitorGroup extends Model
{
    protected $table = 'monitor_groups';

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monitors(): HasMany
    {
        return $this->hasMany(Monitor::class, 'monitor_group_id');
    }

    public function statusPages(): BelongsToMany
    {
        return $this->belongsToMany(StatusPage::class, 'status_page_group', 'monitor_group_id', 'status_page_id')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    /** Historique des appartenances des monitors à ce groupe (périodes avec joined_at / left_at). */
    public function membershipHistory(): HasMany
    {
        return $this->hasMany(MonitorGroupMembershipHistory::class, 'monitor_group_id')
            ->orderByDesc('joined_at');
    }

    /** Snapshots périodiques du statut du groupe pour l’historique uptime. */
    public function snapshots(): HasMany
    {
        return $this->hasMany(MonitorGroupSnapshot::class, 'monitor_group_id')->orderBy('recorded_at');
    }

    /**
     * Aggregated status from monitors: up (all up or empty), down (all down), degraded (mixed).
     */
    public function getStatus(): string
    {
        $counts = $this->monitors()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();
        $up = (int) ($counts['up'] ?? 0);
        $down = (int) ($counts['down'] ?? 0);
        $total = $up + $down + (int) ($counts['unknown'] ?? 0);
        if ($total === 0) {
            return 'up';
        }
        if ($up === $total) {
            return 'up';
        }
        if ($down === $total) {
            return 'down';
        }

        return 'degraded';
    }

    /**
     * Compte les monitors par statut (pour les snapshots).
     *
     * @return array{up: int, down: int, unknown: int}
     */
    public function getStatusCounts(): array
    {
        $counts = $this->monitors()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status')->all();

        return [
            'up' => (int) ($counts['up'] ?? 0),
            'down' => (int) ($counts['down'] ?? 0),
            'unknown' => (int) ($counts['unknown'] ?? 0),
        ];
    }

    /** Uptime du groupe sur 24h / 7j / 30j (part des snapshots où status = up). */
    public function getUptimeStats(): array
    {
        $now = now();
        $t24 = $now->copy()->subHours(24);
        $t7d = $now->copy()->subHours(24 * 7);
        $t30d = $now->copy()->subHours(24 * 30);

        $row = MonitorGroupSnapshot::query()
            ->where('monitor_group_id', $this->id)
            ->where('recorded_at', '>=', $t30d)
            ->selectRaw("
                SUM(CASE WHEN recorded_at >= ? AND status = 'up' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN recorded_at >= ? THEN 1 ELSE 0 END), 0) AS pct_24h,
                SUM(CASE WHEN recorded_at >= ? AND status = 'up' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN recorded_at >= ? THEN 1 ELSE 0 END), 0) AS pct_7d,
                SUM(CASE WHEN recorded_at >= ? AND status = 'up' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN recorded_at >= ? THEN 1 ELSE 0 END), 0) AS pct_30d
            ", [$t24, $t24, $t7d, $t7d, $t30d, $t30d])
            ->first();

        if (! $row || ($row->pct_24h === null && $row->pct_7d === null && $row->pct_30d === null)) {
            return ['24h' => null, '7d' => null, '30d' => null];
        }

        return [
            '24h' => $row->pct_24h !== null ? round((float) $row->pct_24h, 2) : null,
            '7d' => $row->pct_7d !== null ? round((float) $row->pct_7d, 2) : null,
            '30d' => $row->pct_30d !== null ? round((float) $row->pct_30d, 2) : null,
        ];
    }
}
