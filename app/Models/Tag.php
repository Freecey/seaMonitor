<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'slug',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'monitor_tag');
    }

    public static function findOrCreateForUser(int $userId, string $name): self
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            $slug = Str::slug(Str::random(8));
        }

        return self::query()->firstOrCreate(
            ['user_id' => $userId, 'slug' => $slug],
            ['name' => $name]
        );
    }
}
