<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Barang berstok: bahan baku, kemasan, barang jadi, perlengkapan. */
class Item extends Model
{
    protected $guarded = ['id'];

    /**
     * Bahan baku dan Komponen = dasar resep (mis. sekam bakar, cocopeat; kemasan, label).
     * Produk = barang yang dijual; dibeli jadi atau diproduksi (lihat Cara pengadaan).
     */
    public const JENIS = [
        'Bahan baku' => 'Bahan baku',
        'Komponen' => 'Komponen',
        'Produk' => 'Produk',
    ];

    public const KETERANGAN_JENIS = [
        'Bahan baku' => 'Bahan yang diolah/dicampur, mis. sekam bakar, cocopeat, tanah.',
        'Komponen' => 'Pelengkap produk jadi, mis. kemasan, label, stiker, tali.',
        'Produk' => 'Barang yang dijual. Pilih cara pengadaan: Beli (barang jadi) atau Produksi.',
    ];

    public const PENGADAAN = ['Beli' => 'Beli', 'Produksi' => 'Produksi', 'Beli & produksi' => 'Beli & produksi'];

    public const SATUAN = ['kg', 'gram', 'liter', 'ml', 'pcs', 'lembar', 'meter', 'rol', 'set', 'karung', 'pak'];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:3',
            'avg_cost' => 'decimal:2',
            'last_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function setCodeAttribute(?string $v): void
    {
        $this->attributes['code'] = strtoupper(trim((string) $v));
    }

    public function units(): HasMany { return $this->hasMany(ItemUnit::class)->orderBy('factor'); }
    public function levels(): HasMany { return $this->hasMany(StockLevel::class); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchaseItems(): HasMany { return $this->hasMany(PurchaseItem::class); }
    public function recipes(): HasMany { return $this->hasMany(Recipe::class); }
    public function variant(): HasOne { return $this->hasOne(ProductVariant::class); }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Tambahkan kolom total_qty (jumlah semua gudang). */
    public function scopeDenganStok(Builder $q): Builder
    {
        return $q->withSum('levels as total_qty', 'qty');
    }

    public function totalStok(): float
    {
        // total_qty dari withSum bernilai null bila belum ada stok; jangan query ulang per baris
        return (float) (array_key_exists('total_qty', $this->attributes) ? $this->total_qty : $this->levels()->sum('qty'));
    }

    public function keadaan(): string
    {
        $stok = $this->totalStok();

        return match (true) {
            $stok <= 0 => 'Habis',
            (float) $this->min_stock > 0 && $stok <= (float) $this->min_stock => 'Menipis',
            default => 'Aman',
        };
    }

    public function bisaDiproduksi(): bool
    {
        return in_array($this->procurement, ['Produksi', 'Beli & produksi'], true);
    }

    public static function angka(float|string|null $n, int $d = 3): string
    {
        $s = number_format((float) $n, $d, ',', '.');

        return $d > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
    }
}
