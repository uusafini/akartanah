<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Protokol tanaman: patokan cara membibitkan satu jenis tanaman (seperti resep untuk bibit). */
class PlantProtocol extends Model
{
    protected $guarded = ['id'];

    public const KATEGORI = ['Tanaman hias' => 'Tanaman hias', 'Tanaman buah' => 'Tanaman buah'];

    public const METODE = [
        'Semai biji' => 'Semai biji',
        'Stek' => 'Stek',
        'Cangkok' => 'Cangkok',
        'Sambung / okulasi' => 'Sambung / okulasi',
        'Pisah anakan' => 'Pisah anakan',
    ];

    /** Tahap bawaan per metode (nama, perkiraan hari). */
    public const TAHAP_BAWAAN = [
        'Semai biji' => [['nama' => 'Semai', 'hari' => 14], ['nama' => 'Sapih', 'hari' => 21], ['nama' => 'Pembesaran', 'hari' => 45]],
        'Stek' => [['nama' => 'Perakaran', 'hari' => 30], ['nama' => 'Pindah pot', 'hari' => 14], ['nama' => 'Pembesaran', 'hari' => 45]],
        'Cangkok' => [['nama' => 'Pembentukan akar', 'hari' => 45], ['nama' => 'Potong & pindah pot', 'hari' => 14], ['nama' => 'Adaptasi', 'hari' => 30]],
        'Sambung / okulasi' => [['nama' => 'Batang bawah', 'hari' => 60], ['nama' => 'Penyambungan', 'hari' => 30], ['nama' => 'Pembesaran', 'hari' => 60]],
        'Pisah anakan' => [['nama' => 'Pemisahan', 'hari' => 7], ['nama' => 'Adaptasi', 'hari' => 21], ['nama' => 'Pembesaran', 'hari' => 30]],
    ];

    public const KEGIATAN = [
        'Semai / tanam' => 'Semai / tanam',
        'Siram' => 'Siram',
        'Pupuk' => 'Pupuk',
        'Semprot hama / penyakit' => 'Semprot hama / penyakit',
        'Sapih / pindah pot' => 'Sapih / pindah pot',
        'Seleksi / afkir' => 'Seleksi / afkir',
        'Hitung tumbuh' => 'Hitung tumbuh',
        'Pangkas / rawat' => 'Pangkas / rawat',
        'Pengamatan' => 'Pengamatan',
        'Lainnya' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return ['stages' => 'array', 'care' => 'array', 'is_active' => 'boolean', 'target_germination' => 'decimal:2', 'target_survival' => 'decimal:2'];
    }

    public function components(): HasMany { return $this->hasMany(PlantProtocolItem::class)->orderBy('sort'); }
    public function outputItem(): BelongsTo { return $this->belongsTo(Item::class, 'output_item_id'); }
    public function batches(): HasMany { return $this->hasMany(NurseryBatch::class); }

    public function getNamaLengkapAttribute(): string
    {
        return trim($this->name.($this->variety ? ' '.$this->variety : ''));
    }

    /** @return list<array{nama:string,hari:int}> */
    public function tahap(): array
    {
        $t = collect((array) $this->stages)->filter(fn ($x) => filled($x['nama'] ?? null))
            ->map(fn ($x) => ['nama' => (string) $x['nama'], 'hari' => max(0, (int) ($x['hari'] ?? 0))])->values()->all();

        return $t ?: (self::TAHAP_BAWAAN[$this->method] ?? self::TAHAP_BAWAAN['Semai biji']);
    }

    public function lamaHari(): int
    {
        return array_sum(array_column($this->tahap(), 'hari'));
    }

    /** Perkiraan bibit jadi dari jumlah tanam. */
    public function perkiraanJadi(int $tanam): int
    {
        return (int) floor($tanam * (float) $this->target_germination / 100 * (float) $this->target_survival / 100);
    }

    /** Perkiraan biaya bahan per bibit jadi (bahan semai + sapih, HPP stok saat ini). */
    public function perkiraanBahanPerBibit(): float
    {
        $this->loadMissing('components.item');
        $tanam = 1000;
        $jadi = max(1, $this->perkiraanJadi($tanam));
        $tumbuh = $tanam * (float) $this->target_germination / 100;
        $total = 0.0;
        foreach ($this->components as $k) {
            $dasar = $k->stage === 'Sapih' ? $tumbuh : $tanam;
            $total += $k->kebutuhan($dasar) * (float) $k->item?->avg_cost;
        }

        return round($total / $jadi, 2);
    }
}
