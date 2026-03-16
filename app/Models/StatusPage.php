<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class StatusPage extends Model
{
    private const SHORT_SLUG_LENGTH = 8;

    /** Admin routes (show, edit, update, destroy) use admin_slug; public page uses slug via route('status.show', $statusPage->slug). */
    public function getRouteKeyName(): string
    {
        return 'admin_slug';
    }

    protected static function booted(): void
    {
        static::creating(function (StatusPage $statusPage): void {
            if (empty($statusPage->admin_slug)) {
                $statusPage->admin_slug = self::generateShortAdminSlug();
            }
        });
    }

    /** Slug court unique pour les URLs d’admin (/status-pages/{admin_slug}). */
    public static function generateShortAdminSlug(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        do {
            $slug = '';
            for ($i = 0; $i < self::SHORT_SLUG_LENGTH; $i++) {
                $slug .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (self::query()->where('admin_slug', $slug)->exists());

        return $slug;
    }

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'admin_slug',
        'description',
        'is_public',
        'history_minutes',
        'history_bars',
        'public_options',
    ];

    protected $attributes = [
        'public_options' => '{}',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'history_minutes' => 'integer',
            'history_bars' => 'integer',
            'public_options' => 'array',
        ];
    }

    /** Options par défaut pour l’apparence de la page publique. */
    public static function defaultPublicOptions(): array
    {
        return [
            'theme' => 'auto',
            'primary_color' => null,
            'hide_branding' => false,
            'logo_url' => null,
            'template' => 'default',
        ];
    }

    /** Templates disponibles pour la page publique. */
    public static function publicTemplateOptions(): array
    {
        return [
            'default' => 'Classique',
            'dashboard' => 'Tableau de bord',
            'dashboard-compact' => 'Tableau de bord compact',
            'compact' => 'Compact',
            'minimal' => 'Minimal',
        ];
    }

    /** Retourne les options publiques fusionnées avec les défauts. */
    public function getPublicOptions(): array
    {
        return array_merge(self::defaultPublicOptions(), $this->public_options ?? []);
    }

    /** Valeurs possibles pour la barre d’historique (en minutes). */
    public static function historyMinutesOptions(): array
    {
        return [
            30 => '30 min',
            60 => '1 h',
            120 => '2 h',
            360 => '6 h',
            720 => '12 h',
            1440 => '24 h',
        ];
    }

    /** Nombre de barres affichées (fixe, quelle que soit la durée). */
    public static function historyBarsOptions(): array
    {
        return [
            15 => '15 barres',
            30 => '30 barres',
            60 => '60 barres',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'status_page_monitor')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('status_page_monitor.sort_order');
    }

    /** Groups included on this status page (each group's monitors are shown in the "group" section). */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(MonitorGroup::class, 'status_page_group', 'status_page_id', 'monitor_group_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('status_page_group.sort_order');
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

    /** @deprecated Utiliser generateShortSlug() pour un slug court. */
    public static function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $n = 0;
        while (true) {
            $q = self::query()->where('slug', $slug);
            if ($excludeId !== null) {
                $q->where('id', '!=', $excludeId);
            }
            if (! $q->exists()) {
                return $slug;
            }
            $slug = $base . '-' . (++$n);
        }
    }
}
