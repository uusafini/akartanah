<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3', 'percent' => 'decimal:2', 'per_unit' => 'decimal:3'];
    }

    protected static function booted(): void
    {
        static::saving(fn (RecipeItem $k) => $k->hitungQty());
    }

    /**
     * Jumlah untuk satu resep (dipakai produksi dan HPP):
     * bahan = hasil per resep × bahan per unit × persen; komponen = hasil per resep × jumlah per unit.
     */
    public function hitungQty(): static
    {
        $r = $this->recipe;
        if (! $r) {
            return $this;
        }
        $hasil = (float) $r->output_qty;
        if ($this->role === 'bahan' && $this->percent !== null) {
            $this->qty = round($hasil * (float) $r->material_per_unit * (float) $this->percent / 100, 3);
        } elseif ($this->role === 'komponen' && $this->per_unit !== null) {
            $this->qty = round($hasil * (float) $this->per_unit, 3);
        }

        return $this;
    }

    public function recipe(): BelongsTo { return $this->belongsTo(Recipe::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
