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
        'Setengah jadi' => 'Setengah jadi',
        'Produk' => 'Produk',
    ];

    public const KETERANGAN_JENIS = [
        'Bahan baku' => 'Bahan yang diolah/dicampur, mis. sekam bakar, cocopeat, tanah.',
        'Komponen' => 'Pelengkap produk jadi, mis. kemasan, label, stiker, tali.',
        'Setengah jadi' => 'Hasil olahan atau racikan curah yang dipakai lagi untuk produk lain, mis. arang sekam curah, media racik curah.',
        'Produk' => 'Barang yang dijual. Pilih alur produknya: Dagang, Kemas, Racik, Olah, Murni, atau Budidaya.',
    ];

    /**
     * Alur produk: cara sebuah Produk / Setengah jadi dibuat. Kode dipakai di lencana, filter, dan laporan.
     * [label, keterangan, warna lencana]
     */
    public const ALUR = [
        'DG' => ['Dagang', 'Dibeli jadi, dijual apa adanya.', 'gray'],
        'KM' => ['Kemas', 'Barang jadi atau curah ditambah/diganti kemasan; isinya tidak berubah.', 'info'],
        'RC' => ['Racik', 'Dua bahan atau lebih dicampur jadi komposisi baru, lalu dikemas.', 'success'],
        'OL' => ['Olah', 'Bahan mentah yang dibeli diubah sifatnya lewat tahapan (bakar, fermentasi, cuci, ayak).', 'warning'],
        'MR' => ['Murni', 'Diolah dari bahan hasil sendiri, proses panjang dan berjadwal (mis. kompos).', 'primary'],
        'BD' => ['Budidaya', 'Tanaman hidup yang dirawat sampai siap jual (menu Pembibitan).', 'success'],
    ];

    /** Alur yang dibuat lewat resep & produksi. */
    public const ALUR_RESEP = ['KM', 'RC', 'OL', 'MR'];

    /** @return array<string,string> kode => label */
    public static function pilihanAlur(): array
    {
        return array_map(fn ($a) => $a[0], self::ALUR);
    }

    public const PENGADAAN = ['Beli' => 'Beli', 'Produksi' => 'Produksi', 'Beli & produksi' => 'Beli & produksi'];

    public const SATUAN = ['kg', 'gram', 'liter', 'ml', 'pcs', 'lembar', 'meter', 'rol', 'set', 'karung', 'pak'];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:3',
            'avg_cost' => 'decimal:2',
            'last_cost' => 'decimal:2',
            'is_active' => 'boolean',
            'can_buy' => 'boolean',
            'own_source' => 'boolean',
            'est_cost' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Cara pengadaan lama (Beli / Produksi / Beli & produksi) diturunkan dari alur, agar bagian lain tetap bekerja.
        static::saving(function (Item $i) {
            if (! in_array($i->type, ['Produk', 'Setengah jadi'], true)) {
                $i->flow = null;
                $i->can_buy = false;
                if (! in_array($i->procurement, self::PENGADAAN, true)) {
                    $i->procurement = 'Beli';
                }

                return;
            }
            // kode lama yang hanya mengubah cara pengadaan: sesuaikan alurnya
            if (! $i->flow || ($i->isDirty('procurement') && ! $i->isDirty('flow') && $i->procurement !== $i->pengadaanDariAlur())) {
                $i->flow = match ($i->procurement) {
                    'Produksi' => $i->type === 'Setengah jadi' ? 'OL' : 'RC',
                    'Beli & produksi' => 'RC',
                    default => $i->type === 'Setengah jadi' ? 'RC' : 'DG',
                };
                if ($i->procurement === 'Beli & produksi') {
                    $i->can_buy = true;
                }
            }
            if ($i->flow === 'DG') {
                $i->can_buy = false;
            }
            $i->procurement = $i->pengadaanDariAlur();
        });
    }

    public function pengadaanDariAlur(): string
    {
        return match (true) {
            $this->flow === 'DG' => 'Beli',
            (bool) $this->can_buy => 'Beli & produksi',
            default => 'Produksi',
        };
    }

    public function alurLabel(): ?string
    {
        return $this->flow ? (self::ALUR[$this->flow][0] ?? $this->flow) : null;
    }

    /**
     * Harga pokok acuan per satuan: HPP rata-rata stok; bila belum ada, taksiran harga pasar (bahan hasil sendiri),
     * lalu perkiraan dari resep utama (barang setengah jadi yang belum pernah diproduksi). Dipakai perkiraan HPP resep bertingkat.
     */
    public function hppAcuan(int $dalam = 0): float
    {
        if ((float) $this->avg_cost > 0) {
            return (float) $this->avg_cost;
        }
        if ((float) $this->est_cost > 0) {
            return (float) $this->est_cost;
        }
        if ($dalam < 5 && in_array($this->flow, self::ALUR_RESEP, true)) {
            $resep = Recipe::query()->where('item_id', $this->id)->where('is_active', true)->orderByDesc('is_default')->first();
            if ($resep) {
                return $resep->rincianHpp($dalam + 1)['per_unit'];
            }
        }

        return 0.0;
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
        return in_array($this->flow, self::ALUR_RESEP, true);
    }

    public static function angka(float|string|null $n, int $d = 3): string
    {
        $s = number_format((float) $n, $d, ',', '.');

        return $d > 0 ? rtrim(rtrim($s, '0'), ',') : $s;
    }
}
