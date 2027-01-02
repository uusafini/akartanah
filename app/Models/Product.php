<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'specs' => 'array',
            'collections' => 'array',
            'gallery' => 'array',
        ];
    }

    public const STATUS = ['Aktif' => 'Aktif', 'Uji pasar' => 'Uji pasar', 'Nonaktif' => 'Nonaktif'];
    public const LINI = ['AkarTanah Originals' => 'AkarTanah Originals', 'AkarTanah Select' => 'AkarTanah Select', 'AkarTanah Solutions' => 'AkarTanah Solutions', 'AkarTanah Learn' => 'AkarTanah Learn', 'Seri Galuh' => 'Seri Galuh'];

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function variants(): HasMany { return $this->hasMany(ProductVariant::class)->orderBy('sort'); }
    public function batches(): HasMany { return $this->hasMany(Batch::class); }

    public function hargaTerendah(): ?int { return $this->variants->min('price'); }

    /** Produk yang tampil di website: status Aktif/Uji pasar dan punya minimal satu varian aktif berharga. */
    public function scopeTayang($query)
    {
        return $query->whereIn('status', ['Aktif', 'Uji pasar'])
            ->whereHas('variants', fn ($v) => $v->where('is_active', true)->where('price', '>', 0));
    }
}
