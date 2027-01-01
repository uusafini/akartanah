<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Isi paket: varian tanpa stok sendiri, dirakit dari barang saat terjual. */
class VariantComponent extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3'];
    }

    public function variant(): BelongsTo { return $this->belongsTo(ProductVariant::class, 'product_variant_id'); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
