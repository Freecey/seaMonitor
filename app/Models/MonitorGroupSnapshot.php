<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitorGroupSnapshot extends Model
{
    protected $table = 'monitor_group_snapshots';

    public $timestamps = false;

    protected $fillable = [
        'monitor_group_id',
        'status',
        'up_count',
        'down_count',
        'unknown_count',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'up_count' => 'integer',
            'down_count' => 'integer',
            'unknown_count' => 'integer',
        ];
    }

    public function monitorGroup(): BelongsTo
    {
        return $this->belongsTo(MonitorGroup::class, 'monitor_group_id');
    }
}
