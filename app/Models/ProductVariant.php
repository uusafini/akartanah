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
        // Harga jual hanya boleh diubah Owner & Superadmin. Pengguna lain (mis. Admin) tidak bisa mengubahnya
        // lewat jalan mana pun; varian baru dari mereka disimpan nonaktif dengan tanda "menunggu harga".
        static::saving(function (ProductVariant $v) {
            if (! auth()->check() || app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }
            if (! \App\Support\Harga::bolehUbah()) {
                if ($v->exists) {
                    foreach (['price', 'compare_price', 'price_pending'] as $k) {
                        if ($v->isDirty($k)) {
                            $v->{$k} = $v->getOriginal($k);
                        }
                    }
                    if ($v->price_pending && $v->isDirty('is_active')) {
                        $v->is_active = false;
                    }
                } else {
                    $v->price = 0;
                    $v->compare_price = null;
                    $v->price_pending = true;
                    $v->is_active = false;
                }

                return;
            }
            // Owner/Superadmin mengisi harga untuk varian yang menunggu: langsung tayang.
            if ($v->price_pending && (int) $v->price > 0) {
                $v->price_pending = false;
                $v->is_active = true;
            }
        });

        static::created(function (ProductVariant $v) {
            if ($v->item_id || ! $v->product || $v->product->category?->name === 'Paket & Edukasi' || Item::query()->where('code', strtoupper($v->sku))->exists()) {
                return;
            }
            $galuh = in_array('seri-galuh', (array) $v->product->collections, true);
            $item = Item::query()->create([
                'code' => $v->sku,
                'name' => trim($v->product->name.' · '.$v->name),
                'type' => 'Produk',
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
            'price_pending' => 'boolean',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function priceTiers(): HasMany { return $this->hasMany(PriceTier::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function components(): HasMany { return $this->hasMany(VariantComponent::class)->orderBy('sort')->orderBy('id'); }
}
