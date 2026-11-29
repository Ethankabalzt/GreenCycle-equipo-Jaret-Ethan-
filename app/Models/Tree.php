<?php

namespace App\Models;

use Database\Factories\TreeFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tree extends Model
{
    /** @use HasFactory<TreeFactory> */
    use HasFactory;

    public const ACTIVE = 'ACTIVE';

    public const DEAD = 'DEAD';

    public const MATURE = 'MATURE';

    public const HARVESTED = 'HARVESTED';

    public const MAX_LEVEL = 10;

    public const HEALTH_PER_CARE = 20;

    public const COOLDOWN_MINUTES = 60;

    public const DECAY_HEALTH = 10;

    public const DECAY_INTERVAL_HOURS = 24;

    protected $fillable = [
        'user_id', 'seed_type_id', 'level', 'health', 'progress', 'status',
        'planted_at', 'last_cared_at', 'last_decay_at', 'next_care_at', 'harvested_at',
    ];

    protected $casts = [
        'planted_at' => 'datetime',
        'last_cared_at' => 'datetime',
        'last_decay_at' => 'datetime',
        'next_care_at' => 'datetime',
        'harvested_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function seedType(): BelongsTo
    {
        return $this->belongsTo(SeedType::class);
    }

    public function cares(): HasMany
    {
        return $this->hasMany(Care::class);
    }

    /**
     * Cuidados necesarios para subir de nivel. La fuente de verdad es
     * seed_types.cares_by_level; se sanea a 1 para evitar divisiones por cero.
     */
    protected function requiredCares(): Attribute
    {
        return Attribute::get(fn (): int => max(1, (int) ($this->seedType?->cares_by_level ?? 0)));
    }

    /**
     * Porcentaje de la barra de progreso dentro del nivel actual.
     */
    protected function progressPercent(): Attribute
    {
        return Attribute::get(function (): int {
            if ($this->status === self::MATURE || $this->status === self::HARVESTED || $this->level >= self::MAX_LEVEL) {
                return 100;
            }

            $progress = max(0, (int) $this->progress);

            return min(100, (int) round($progress / $this->required_cares * 100));
        });
    }

    public function activeEffects(): HasMany
    {
        return $this->hasMany(ActiveEffect::class);
    }

    /**
     * Un árbol está protegido mientras tenga un efecto PROTECTOR vigente.
     */
    public function hasActiveProtector(): bool
    {
        return $this->activeEffects()
            ->where('active_flag', true)
            ->where('expires_at', '>', now())
            ->whereHas('shopItem', fn ($query) => $query->where('type', ShopItem::PROTECTOR))
            ->exists();
    }
}
