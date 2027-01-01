<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'percent' => 'decimal:2', 'per_unit' => 'decimal:3', 'loss_pct' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(fn (RecipeItem $k) => $k->hitungQty());
    }

    /**
     * Jumlah untuk satu resep (dipakai produksi dan HPP):
     * bahan = hasil per resep × bahan per unit × persen; komponen = hasil per resep × jumlah per unit; keduanya ÷ (1 − susut).
     */
    public function hitungQty(): static
    {
        $r = $this->recipe;
        if (! $r) {
            return $this;
        }
        $hasil = (float) $r->output_qty;
        // Susut menaikkan kebutuhan: butuh bersih ÷ (1 − susut)
        $faktor = 1 / max(0.01, 1 - min(95, max(0, (float) $this->loss_pct)) / 100);
        if ($this->role === 'bahan' && $this->percent !== null) {
            $this->qty = round($hasil * (float) $r->material_per_unit * (float) $this->percent / 100 * $faktor, 3);
        } elseif ($this->role === 'komponen' && $this->per_unit !== null) {
            $this->qty = round($hasil * (float) $this->per_unit * $faktor, 3);
        }

        return $this;
    }

    public function recipe(): BelongsTo { return $this->belongsTo(Recipe::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
