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
            'is_held' => 'boolean', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'packed_qty' => 'decimal:3',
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
    /** Produksi curah asal (untuk produksi Kemas dari curah). */
    public function parent(): BelongsTo { return $this->belongsTo(Production::class, 'parent_id'); }
    /** Hasil kemas dari produksi curah ini. */
    public function children(): HasMany { return $this->hasMany(Production::class, 'parent_id')->orderBy('id'); }
    public function sourceBatch(): BelongsTo { return $this->belongsTo(Batch::class, 'source_batch_id'); }

    /** Sisa hasil curah yang belum dikemas. */
    public function sisaCurah(): float
    {
        return max(0, round((float) $this->actual_qty - (float) $this->packed_qty, 3));
    }

    /**
     * Resep Kemas yang isinya barang hasil produksi ini (mis. Arang sekam curah → pouch 5 L dan 20 L).
     * @return \Illuminate\Support\Collection<int, Recipe>
     */
    public function resepKemas(): \Illuminate\Support\Collection
    {
        return Recipe::query()->where('is_active', true)
            ->whereHas('item', fn ($q) => $q->where('flow', 'KM'))
            ->whereHas('components', fn ($q) => $q->where('role', 'bahan')->where('item_id', $this->item_id))
            ->with(['item', 'components'])->get()->sortBy('item.name')->values();
    }

    /** Kemas dari stok isi tanpa batch (mis. curah yang dibeli jadi): satu produksi Kemas, langsung selesai. */
    public static function kemasLangsung(Recipe $resep, float $jumlah, int $gudang, string $tanggal, ?string $catatan = null): self
    {
        return DB::transaction(function () use ($resep, $jumlah, $gudang, $tanggal, $catatan) {
            $p = static::query()->create([
                'recipe_id' => $resep->id, 'item_id' => $resep->item_id, 'warehouse_id' => $gudang, 'produced_on' => $tanggal, 'target_qty' => $jumlah,
                'extra_cost' => (float) $resep->output_qty > 0 ? (int) round((int) $resep->extra_cost * $jumlah / (float) $resep->output_qty) : 0,
                'notes' => $catatan,
            ]);
            $p->susunKebutuhan();
            $p->refresh()->mulai($tanggal);
            $p->refresh()->selesaikan($jumlah, [], null, $tanggal);

            return $p->refresh();
        });
    }

    /**
     * Produksi curah yang masih punya sisa untuk dikemas, paling lama dulu.
     * @return \Illuminate\Support\Collection<int, Production>
     */
    public static function curahTersedia(int $itemId, int $gudang): \Illuminate\Support\Collection
    {
        return static::query()->where('item_id', $itemId)->where('warehouse_id', $gudang)->where('status', 'Selesai')
            ->with('batch')->orderBy('produced_on')->orderBy('id')->get()
            ->filter(fn (Production $p) => $p->sisaCurah() > 0)->values();
    }

    /**
     * Kemas hasil curah ke beberapa ukuran sekaligus. $baris = [recipe_id => jumlah unit].
     * Tiap ukuran jadi satu produksi Kemas (langsung selesai) dengan batch yang sama dengan curahnya.
     * @return list<Production>
     */
    public function kemas(array $baris, ?string $tanggal = null): array
    {
        if ($this->status !== 'Selesai') {
            throw new RuntimeException('Curah harus selesai diproduksi sebelum dikemas.');
        }
        $baris = array_filter(array_map('floatval', $baris), fn ($n) => $n > 0);
        if (! $baris) {
            throw new RuntimeException('Isi jumlah minimal satu ukuran.');
        }
        $tanggal ??= today()->toDateString();
        $butuh = 0.0;
        foreach ($baris as $resepId => $jumlah) {
            $r = Recipe::query()->with('components')->findOrFail($resepId);
            $butuh += (float) $r->output_qty > 0 ? $jumlah * (float) $r->components->where('role', 'bahan')->where('item_id', $this->item_id)->sum('qty') / (float) $r->output_qty : 0;
        }
        if ($butuh > $this->sisaCurah() + 0.0005) {
            throw new RuntimeException('Curah tidak cukup: butuh '.Item::angka($butuh).', sisa '.Item::angka($this->sisaCurah()).' '.$this->item?->unit.'.');
        }

        return DB::transaction(function () use ($baris, $tanggal) {
            $hasil = [];
            foreach ($baris as $resepId => $jumlah) {
                $resep = Recipe::query()->with('item')->findOrFail($resepId);
                $p = static::query()->create([
                    'recipe_id' => $resep->id, 'item_id' => $resep->item_id, 'warehouse_id' => $this->warehouse_id,
                    'produced_on' => $tanggal, 'target_qty' => $jumlah,
                    'extra_cost' => (float) $resep->output_qty > 0 ? (int) round((int) $resep->extra_cost * $jumlah / (float) $resep->output_qty) : 0,
                    'parent_id' => $this->id, 'source_batch_id' => $this->batch_id,
                    'notes' => 'Dikemas dari '.$this->number.' ('.$this->item?->name.')',
                ]);
                $p->susunKebutuhan();
                $p->refresh()->mulai($tanggal);
                $p->refresh()->selesaikan($jumlah, [], null, $tanggal);
                $hasil[] = $p->refresh();
            }
            \App\Support\Aktivitas::aksi('Produksi', 'Kemas dari curah '.$this->number.': '.collect($hasil)->map(fn ($p) => Item::angka($p->actual_qty).' × '.$p->item?->name)->implode(', '), $this);

            return $hasil;
        });
    }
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
            if ($this->source_batch_id && ($asal = Batch::query()->find($this->source_batch_id))) {
                // Kemas dari curah: batch sama dengan curahnya, tidak perlu uji ulang
                $jalan = $asal->timeline ?? [];
                $jalan[] = ['tanggal' => static::tglPendek($tanggal), 'kegiatan' => 'Dikemas: '.Item::angka($this->target_qty).' × '.$item?->name.' ('.$this->number.')'];
                $varian = $item?->variant;
                $ukuran = collect(array_filter(array_map('trim', explode(',', (string) $asal->size))))->push($varian?->name)->filter()->unique()->implode(', ');
                $asal->forceFill(['timeline' => $jalan, 'product_id' => $asal->product_id ?? $varian?->product_id, 'size' => $ukuran ?: $asal->size])->save();
                $batch = $asal;
            } elseif ($item?->batch_line && $item?->batch_code) {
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
        \App\Support\Aktivitas::aksi('Produksi', 'Produksi selesai: '.$this->number, $this, ['Hasil' => $hasil]);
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
                    // Kemas dari curah: curah yang dipakai tercatat sudah dikemas; bila masih tertahan, tahanannya pindah ke hasil kemas
                    if ($this->parent_id && ($induk = static::query()->lockForUpdate()->find($this->parent_id)) && $induk->item_id === $k->item_id) {
                        $dikemas = min($jumlah, $induk->sisaCurah());
                        if ($induk->is_held && $dikemas > 0) {
                            static::ubahTertahan($induk->item_id, $induk->warehouse_id, -$dikemas);
                        }
                        $induk->forceFill(['packed_qty' => round((float) $induk->packed_qty + $dikemas, 3)])->save();
                    } elseif (! $this->parent_id) {
                        // Curah dipakai produksi lain (mis. racikan): kurangi sisa batch curah paling lama dulu
                        $butuh = $jumlah;
                        foreach (static::curahTersedia($k->item_id, $this->warehouse_id) as $asal) {
                            if ($butuh <= 0) {
                                break;
                            }
                            $ambil = min($butuh, $asal->sisaCurah());
                            if ($asal->is_held) {
                                static::ubahTertahan($asal->item_id, $asal->warehouse_id, -$ambil);
                            }
                            $asal->forceFill(['packed_qty' => round((float) $asal->packed_qty + $ambil, 3)])->save();
                            $butuh = round($butuh - $ambil, 3);
                        }
                    }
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
        \App\Support\Aktivitas::aksi('Produksi', 'Produksi dibatalkan: '.$this->number, $this);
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
                $sisa = $p->sisaCurah();
                static::ubahTertahan($p->item_id, $p->warehouse_id, $harusTahan ? $sisa : -$sisa);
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
