<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function promo(): BelongsTo { return $this->belongsTo(Promo::class); }
    public function variant(): BelongsTo { return $this->belongsTo(ProductVariant::class, 'product_variant_id'); }
}
