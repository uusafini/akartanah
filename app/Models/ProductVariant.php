<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $table = 'product_variants';

    protected $guarded = ['id'];

    /** Varian baru otomatis dibuatkan barang jadi (kecuali produk kategori Paket & Edukasi atau sudah dipilih barangnya). */
    protected static function booted(): void
    {
        static::created(function (ProductVariant $v) {
            if ($v->item_id || ! $v->product || $v->product->category?->name === 'Paket & Edukasi' || Item::query()->where('code', strtoupper($v->sku))->exists()) {
                return;
            }
            $galuh = in_array('seri-galuh', (array) $v->product->collections, true);
            $item = Item::query()->create([
                'code' => $v->sku,
                'name' => trim($v->product->name.' · '.$v->name),
                'type' => $galuh ? 'Barang jadi produksi' : 'Barang jadi beli',
                'procurement' => $galuh ? 'Produksi' : 'Beli',
                'unit' => 'pcs',
            ]);
            $v->forceFill(['item_id' => $item->id])->saveQuietly();
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'allow_preorder' => 'boolean',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function priceTiers(): HasMany { return $this->hasMany(PriceTier::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function components(): HasMany { return $this->hasMany(VariantComponent::class)->orderBy('sort')->orderBy('id'); }
}
