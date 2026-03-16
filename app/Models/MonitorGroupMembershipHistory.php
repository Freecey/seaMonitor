<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitorGroupMembershipHistory extends Model
{
    protected $table = 'monitor_group_membership_history';

    public $timestamps = false;

    protected $fillable = [
        'monitor_id',
        'monitor_group_id',
        'group_name',
        'joined_at',
        'left_at',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public function monitorGroup(): BelongsTo
    {
        return $this->belongsTo(MonitorGroup::class, 'monitor_group_id');
    }

    /** Nom du groupe pour l’affichage (relation ou snapshot). */
    public function getDisplayGroupNameAttribute(): string
    {
        if ($this->group_name !== null && $this->group_name !== '') {
            return $this->group_name;
        }

        return $this->monitorGroup?->name ?? 'Groupe supprimé';
    }
}
