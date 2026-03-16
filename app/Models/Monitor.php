<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Monitor extends Model
{
    use HasFactory;

    private const SHORT_SLUG_LENGTH = 8;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        static::creating(function (Monitor $monitor): void {
            if (empty($monitor->slug)) {
                $monitor->slug = self::generateShortSlug();
            }
        });
    }

    /** Génère un slug court unique (alphanumérique minuscules). */
    public static function generateShortSlug(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        do {
            $slug = '';
            for ($i = 0; $i < self::SHORT_SLUG_LENGTH; $i++) {
                $slug .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (self::query()->where('slug', $slug)->exists());

        return $slug;
    }

    protected $fillable = [
        'user_id',
        'monitor_group_id',
        'name',
        'slug',
        'type',
        'target',
        'port',
        'interval_minutes',
        'retries',
        'retry_interval_seconds',
        'consecutive_failures',
        'next_check_at',
        'last_checked_at',
        'status',
        'timeout_seconds',
        'expected_status_code',
        'expected_keyword',
        'notify_on_down',
        'notify_on_recovery',
        'webhook_url',
        'webhook_type',
        'notify_cert_expiry',
        'cert_expiry_days',
        'ignore_ssl_errors',
    ];

    protected $attributes = [
        'notify_on_down' => true,
        'notify_on_recovery' => true,
        'retries' => 0,
        'retry_interval_seconds' => 60,
        'notify_cert_expiry' => false,
        'cert_expiry_days' => 14,
        'ignore_ssl_errors' => false,
    ];

    protected function casts(): array
    {
        return [
            'next_check_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'notify_on_down' => 'boolean',
            'notify_on_recovery' => 'boolean',
            'notify_cert_expiry' => 'boolean',
            'ignore_ssl_errors' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monitorGroup(): BelongsTo
    {
        return $this->belongsTo(MonitorGroup::class, 'monitor_group_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'monitor_tag');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(MonitorCheck::class)->orderByDesc('checked_at');
    }

    /** Historique des périodes passées dans des groupes (joined_at / left_at). */
    public function groupMembershipHistory(): HasMany
    {
        return $this->hasMany(MonitorGroupMembershipHistory::class, 'monitor_id')->orderByDesc('joined_at');
    }

    /** Schedule next check. Use $afterFailure = true when the check failed and a retry should run soon. */
    public function scheduleNextCheck(bool $afterFailure = false): void
    {
        if ($afterFailure && $this->retries > 0) {
            $this->update([
                'next_check_at' => now()->addSeconds($this->retry_interval_seconds),
            ]);
            return;
        }
        $this->update([
            'next_check_at' => now()->addMinutes($this->interval_minutes),
        ]);
    }

    /**
     * Uptime percentage over the last N hours (based on monitor_checks in that window).
     * Returns null if no checks in the period.
     */
    public function uptimePercentForHours(int $hours): ?float
    {
        $since = now()->subHours($hours);
        $total = $this->checks()->where('checked_at', '>=', $since)->count();
        if ($total === 0) {
            return null;
        }
        $up = $this->checks()->where('checked_at', '>=', $since)->where('status', 'up')->count();

        return round(100.0 * $up / $total, 2);
    }

    /** @return array{24h: ?float, 7d: ?float, 30d: ?float} One query for all three periods. */
    public function getUptimeStats(): array
    {
        $now = now();
        $t24 = $now->copy()->subHours(24);
        $t7d = $now->copy()->subHours(24 * 7);
        $t30d = $now->copy()->subHours(24 * 30);

        $row = MonitorCheck::query()
            ->where('monitor_id', $this->id)
            ->where('checked_at', '>=', $t30d)
            ->selectRaw("
                SUM(CASE WHEN checked_at >= ? AND status = 'up' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN checked_at >= ? THEN 1 ELSE 0 END), 0) AS pct_24h,
                SUM(CASE WHEN checked_at >= ? AND status = 'up' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN checked_at >= ? THEN 1 ELSE 0 END), 0) AS pct_7d,
                SUM(CASE WHEN checked_at >= ? AND status = 'up' THEN 1 ELSE 0 END) * 100.0 / NULLIF(SUM(CASE WHEN checked_at >= ? THEN 1 ELSE 0 END), 0) AS pct_30d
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

    /**
     * When the current "down" streak started (oldest down check after the last up).
     * Returns null if monitor is not down or has no checks.
     */
    public function getDownSince(): ?\Illuminate\Support\Carbon
    {
        if ($this->status !== 'down') {
            return null;
        }
        $lastUp = MonitorCheck::query()
            ->where('monitor_id', $this->id)
            ->where('status', 'up')
            ->max('checked_at');
        $downSince = MonitorCheck::query()
            ->where('monitor_id', $this->id)
            ->where('status', 'down')
            ->when($lastUp !== null, fn ($q) => $q->where('checked_at', '>', $lastUp))
            ->min('checked_at');

        return $downSince !== null ? \Illuminate\Support\Carbon::parse($downSince) : null;
    }
}
