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
        return ['output_qty' => 'decimal:3', 'material_per_unit' => 'decimal:3', 'loss_pct' => 'decimal:2', 'is_default' => 'boolean', 'is_active' => 'boolean', 'steps' => 'array', 'labor_people' => 'integer', 'labor_rate' => 'integer', 'overhead_cost' => 'integer'];
    }

    protected static function booted(): void
    {
        // Biaya tambahan per resep = tenaga kerja + overhead (dipakai produksi dan HPP)
        static::saving(function (Recipe $r) {
            if ($r->labor_people || $r->labor_rate || $r->overhead_cost) {
                $r->extra_cost = (int) $r->labor_people * (int) $r->labor_rate + (int) $r->overhead_cost;
            }
        });

        // Hanya satu resep utama per barang hasil.
        static::saved(function (Recipe $r) {
            // Jumlah per resep dihitung ulang dari komposisi % dan jumlah per unit
            $r->components()->get()->each(fn (RecipeItem $k) => $k->setRelation('recipe', $r)->hitungQty()->saveQuietly());
            if ($r->is_default) {
                static::query()->where('item_id', $r->item_id)->whereKeyNot($r->id)->update(['is_default' => false]);
            }
        });
    }

    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function components(): HasMany { return $this->hasMany(RecipeItem::class)->orderBy('sort')->orderBy('id'); }
    /** Bahan baku (komposisi %) */
    public function bahan(): HasMany { return $this->hasMany(RecipeItem::class)->where('role', 'bahan')->orderBy('sort')->orderBy('id'); }
    /** Komponen: kemasan, label, dll. (jumlah per unit hasil) */
    public function komponen(): HasMany { return $this->hasMany(RecipeItem::class)->where('role', 'komponen')->orderBy('sort')->orderBy('id'); }

    /** Ringkasan komposisi, mis. "Sekam bakar 25% · Cocopeat 25% · Tanah 50%". */
    public function ringkasanKomposisi(): string
    {
        $this->loadMissing('components.item');

        return $this->components->where('role', 'bahan')->map(fn (RecipeItem $k) => $k->item?->name.' '.Item::angka($k->percent).'%')->implode(' · ');
    }
    public function productions(): HasMany { return $this->hasMany(Production::class); }

    /**
     * Rincian HPP satu resep dari HPP bahan saat ini.
     * @return array{bahan: float, komponen: float, tenaga: int, overhead: int, lain: int, total: float, per_unit: float}
     */
    public function rincianHpp(): array
    {
        $this->loadMissing('components.item');
        $bahan = $this->components->where('role', 'bahan')->sum(fn (RecipeItem $k) => (float) $k->qty * (float) $k->item?->avg_cost);
        $komponen = $this->components->where('role', '!=', 'bahan')->sum(fn (RecipeItem $k) => (float) $k->qty * (float) $k->item?->avg_cost);
        $tenaga = (int) $this->labor_people * (int) $this->labor_rate;
        $overhead = (int) $this->overhead_cost;
        $lain = max(0, (int) $this->extra_cost - $tenaga - $overhead);
        $total = $bahan + $komponen + $tenaga + $overhead + $lain;

        return ['bahan' => $bahan, 'komponen' => $komponen, 'tenaga' => $tenaga, 'overhead' => $overhead, 'lain' => $lain, 'total' => $total,
            'per_unit' => (float) $this->output_qty > 0 ? round($total / (float) $this->output_qty, 2) : 0];
    }

    /** Perkiraan HPP per unit hasil dari HPP komponen saat ini. */
    public function perkiraanHpp(): float
    {
        $this->loadMissing('components.item');
        $bahan = $this->components->sum(fn (RecipeItem $k) => (float) $k->qty * (float) $k->item?->avg_cost);

        return (float) $this->output_qty > 0 ? round(($bahan + (int) $this->extra_cost) / (float) $this->output_qty, 2) : 0;
    }
}
