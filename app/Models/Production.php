<?php

namespace App\Models;

use App\Support\Stok;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Produksi: Rencana → Berjalan (batch Kartu Mutu dibuat) → Selesai (bahan keluar, hasil masuk dengan HPP nyata).
 * Stok baru bergerak saat Selesai. Hasil tertahan sampai batchnya Lolos uji.
 */
class Production extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'Rencana', 'is_held' => false, 'extra_cost' => 0];

    public const STATUS = ['Rencana' => 'Rencana', 'Berjalan' => 'Berjalan', 'Selesai' => 'Selesai', 'Batal' => 'Batal'];

    protected function casts(): array
    {
        return [
            'produced_on' => 'date', 'target_qty' => 'decimal:3', 'actual_qty' => 'decimal:3', 'unit_cost' => 'decimal:2',
            'is_held' => 'boolean', 'started_at' => 'datetime', 'finished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Production $p) {
            $p->number ??= static::nomorBaru();
            $p->created_by ??= auth()->id();
            if ($p->recipe_id && ! $p->item_id) {
                $p->item_id = Recipe::query()->whereKey($p->recipe_id)->value('item_id');
            }
        });
    }

    public static function nomorBaru(): string
    {
        $awal = 'PR-'.now()->format('ym').'-';
        $akhir = static::query()->where('number', 'like', $awal.'%')->max('number');

        return $awal.str_pad((string) ((int) substr((string) $akhir, -4) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function recipe(): BelongsTo { return $this->belongsTo(Recipe::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
    public function components(): HasMany { return $this->hasMany(ProductionItem::class)->orderBy('sort')->orderBy('id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function bisaDiubah(): bool
    {
        return $this->status === 'Rencana';
    }

    /** Isi ulang kebutuhan bahan dari resep sesuai target. */
    public function susunKebutuhan(): void
    {
        $resep = $this->recipe()->with('components')->firstOrFail();
        $skala = (float) $resep->output_qty > 0 ? (float) $this->target_qty / (float) $resep->output_qty : 0;
        $this->components()->delete();
        foreach ($resep->components as $i => $k) {
            $this->components()->create(['item_id' => $k->item_id, 'planned_qty' => round((float) $k->qty * $skala, 3), 'sort' => $i]);
        }
        $this->forceFill(['item_id' => $resep->item_id])->save();
    }

    /** @return array<int, array{item: Item, butuh: float, ada: float, kurang: float}> */
    public function kecukupan(): array
    {
        $out = [];
        foreach ($this->components()->with('item')->get() as $k) {
            $ada = (float) StockLevel::query()->where('item_id', $k->item_id)->where('warehouse_id', $this->warehouse_id)->value('qty');
            $butuh = (float) ($k->actual_qty ?? $k->planned_qty);
            $out[] = ['item' => $k->item, 'butuh' => $butuh, 'ada' => $ada, 'kurang' => max(0, round($butuh - $ada, 3))];
        }

        return $out;
    }

    /** Mulai: status Berjalan, batch Kartu Mutu dibuat bila barang hasil punya kode lini dan kode produk. */
    public function mulai(?string $tanggal = null): void
    {
        if ($this->status !== 'Rencana') {
            throw new RuntimeException('Produksi ini sudah '.strtolower($this->status).'.');
        }
        DB::transaction(function () use ($tanggal) {
            $tanggal ??= today()->toDateString();
            $batch = null;
            $item = $this->item;
            if ($item?->batch_line && $item?->batch_code) {
                $varian = $item->variant;
                $batch = Batch::query()->create([
                    'code' => static::kodeBatch($item, $tanggal),
                    'product_id' => $varian?->product_id,
                    'size' => $varian?->name,
                    'produced_at' => $tanggal,
                    'status' => 'Menunggu uji',
                    'timeline' => [['tanggal' => static::tglPendek($tanggal), 'kegiatan' => 'Produksi dimulai ('.$this->number.')']],
                ]);
            }
            $this->forceFill(['status' => 'Berjalan', 'started_at' => now(), 'produced_on' => $tanggal, 'batch_id' => $batch?->id])->save();
        });
    }

    /**
     * Selesai: $pakai = [production_item_id => jumlah nyata]; bahan keluar ("Pakai produksi"),
     * hasil masuk ("Hasil produksi") dengan HPP = (Σ pakai × HPP bahan + biaya tambahan) ÷ hasil nyata.
     */
    public function selesaikan(float $hasil, array $pakai = [], ?int $biayaTambahan = null, ?string $tanggal = null): void
    {
        \App\Support\Aktivitas::aksi('Produksi', 'Produksi selesai: '.$this->code, $this, ['Hasil' => $hasil]);
        if ($this->status !== 'Berjalan') {
            throw new RuntimeException('Produksi harus berstatus Berjalan untuk diselesaikan.');
        }
        if ($hasil <= 0) {
            throw new RuntimeException('Hasil nyata harus lebih dari nol.');
        }
        DB::transaction(function () use ($hasil, $pakai, $biayaTambahan, $tanggal) {
            $tanggal ??= today()->toDateString();
            $total = 0.0;
            foreach ($this->components()->with('item')->get() as $k) {
                $jumlah = round((float) ($pakai[$k->id] ?? $k->planned_qty), 3);
                $hpp = (float) $k->item->fresh()->avg_cost;
                if ($jumlah > 0) {
                    Stok::catat($k->item, $this->warehouse_id, -$jumlah, 'Pakai produksi', sumber: $this,
                        catatan: $this->number.' · '.$this->item?->name, tanggal: $tanggal);
                }
                $k->forceFill(['actual_qty' => $jumlah, 'unit_cost' => $hpp])->save();
                $total += $jumlah * $hpp;
            }
            $biaya = $biayaTambahan ?? (int) $this->extra_cost;
            $hppHasil = round(($total + $biaya) / $hasil, 2);

            Stok::catat($this->item, $this->warehouse_id, $hasil, 'Hasil produksi', hargaPokok: $hppHasil, sumber: $this,
                catatan: trim($this->number.($this->batch ? ' · batch '.$this->batch->code : '')), tanggal: $tanggal);

            $tahan = $this->batch && $this->batch->status !== 'Lolos';
            if ($tahan) {
                static::ubahTertahan($this->item_id, $this->warehouse_id, $hasil);
            }
            if ($this->batch) {
                $jalan = $this->batch->timeline ?? [];
                $jalan[] = ['tanggal' => static::tglPendek($tanggal), 'kegiatan' => 'Selesai diproduksi: '.Item::angka($hasil).' '.$this->item->unit];
                $this->batch->forceFill(['timeline' => $jalan, 'packed_at' => $this->batch->packed_at ?? $tanggal])->save();
            }

            $this->forceFill([
                'status' => 'Selesai', 'finished_at' => now(), 'actual_qty' => $hasil, 'extra_cost' => $biaya,
                'unit_cost' => $hppHasil, 'is_held' => $tahan,
            ])->save();
        });
    }

    public function batalkan(): void
    {
        \App\Support\Aktivitas::aksi('Produksi', 'Produksi dibatalkan: '.$this->code, $this);
        if (! in_array($this->status, ['Rencana', 'Berjalan'], true)) {
            throw new RuntimeException('Produksi yang sudah selesai tidak bisa dibatalkan.');
        }
        DB::transaction(function () {
            if ($this->batch && $this->batch->status === 'Menunggu uji' && ! static::query()->where('batch_id', $this->batch_id)->whereKeyNot($this->id)->exists()) {
                $this->batch->delete();
            }
            $this->forceFill(['status' => 'Batal', 'batch_id' => null])->save();
        });
    }

    /** Dipanggil saat status batch berubah: Lolos melepas stok tertahan, selain Lolos menahannya lagi. */
    public static function sesuaikanTahanan(Batch $batch): void
    {
        foreach (static::query()->where('batch_id', $batch->id)->where('status', 'Selesai')->get() as $p) {
            $harusTahan = $batch->status !== 'Lolos';
            if ($harusTahan !== $p->is_held) {
                static::ubahTertahan($p->item_id, $p->warehouse_id, $harusTahan ? (float) $p->actual_qty : -(float) $p->actual_qty);
                $p->forceFill(['is_held' => $harusTahan])->save();
            }
        }
    }

    private static function ubahTertahan(int $itemId, int $gudangId, float $delta): void
    {
        $level = StockLevel::query()->firstOrCreate(['item_id' => $itemId, 'warehouse_id' => $gudangId]);
        $level->forceFill(['held' => max(0, round((float) $level->held + $delta, 3))])->save();
    }

    /** GL-CP-2701-01: lini-produk-tahunbulan-urutan. */
    public static function kodeBatch(Item $item, string $tanggal): string
    {
        $awal = strtoupper($item->batch_line.'-'.$item->batch_code.'-'.date('ym', strtotime($tanggal)).'-');
        $akhir = Batch::query()->where('code', 'like', $awal.'%')->pluck('code')->map(fn ($c) => (int) substr($c, strlen($awal)))->max() ?? 0;

        return $awal.str_pad((string) ($akhir + 1), 2, '0', STR_PAD_LEFT);
    }

    private static function tglPendek(string $tanggal): string
    {
        return \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('j M');
    }
}
