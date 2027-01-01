<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Resep produksi: komponen (bahan, kemasan) untuk menghasilkan output_qty barang hasil. */
class Recipe extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['output_qty' => 'decimal:3', 'loss_pct' => 'decimal:2', 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Hanya satu resep utama per barang hasil.
        static::saved(function (Recipe $r) {
            if ($r->is_default) {
                static::query()->where('item_id', $r->item_id)->whereKeyNot($r->id)->update(['is_default' => false]);
            }
        });
    }

    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function components(): HasMany { return $this->hasMany(RecipeItem::class)->orderBy('sort')->orderBy('id'); }
    public function productions(): HasMany { return $this->hasMany(Production::class); }

    /** Perkiraan HPP per unit hasil dari HPP komponen saat ini. */
    public function perkiraanHpp(): float
    {
        $this->loadMissing('components.item');
        $bahan = $this->components->sum(fn (RecipeItem $k) => (float) $k->qty * (float) $k->item?->avg_cost);

        return (float) $this->output_qty > 0 ? round(($bahan + (int) $this->extra_cost) / (float) $this->output_qty, 2) : 0;
    }
}
