<?php

namespace App\Models;

use App\Support\Stok;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Satu batch pembibitan. Biaya terkumpul selama batch berjalan:
 * bahan (dari stok) + tenaga + overhead harian (bibit hidup × tarif lokasi per bibit per hari).
 * Saat panen, HPP per bibit = biaya yang belum dibebankan ÷ bibit hidup; biaya bibit mati ikut ditanggung yang hidup.
 */
class NurseryBatch extends Model
{
    protected $guarded = ['id'];

    public const STATUS = ['Berjalan' => 'Berjalan', 'Selesai' => 'Selesai', 'Gagal' => 'Gagal'];

    protected function casts(): array
    {
        return ['sown_on' => 'date', 'expected_ready_on' => 'date', 'closed_on' => 'date', 'overhead_rate' => 'decimal:4', 'harvested_cost' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(function (NurseryBatch $b) {
            $b->code ??= static::kodeBaru($b->sown_on ? CarbonImmutable::parse($b->sown_on) : CarbonImmutable::today());
            $b->created_by ??= auth()->id();
            $b->status ??= 'Berjalan';
            $b->harvested_cost ??= 0;
            $p = PlantProtocol::query()->find($b->plant_protocol_id);
            if ($p) {
                $b->output_item_id ??= $p->output_item_id;
                $b->stage = $b->stage && $b->stage !== 'Semai' ? $b->stage : ($p->tahap()[0]['nama'] ?? 'Semai');
                $b->expected_ready_on ??= CarbonImmutable::parse($b->sown_on)->addDays($p->lamaHari())->toDateString();
            }
            if ((float) $b->overhead_rate == 0.0 && ($g = Warehouse::query()->find($b->warehouse_id))) {
                $b->overhead_rate = $g->tarifBibitHarian();
            }
        });
        static::saved(fn () => Cache::forget('pembibitan:jadwal'));
        static::deleted(fn () => Cache::forget('pembibitan:jadwal'));
    }

    public static function kodeBaru(CarbonImmutable $tgl): string
    {
        $awal = 'PB-'.$tgl->format('ym').'-';
        $akhir = static::query()->where('code', 'like', $awal.'%')->orderByDesc('code')->value('code');

        return $awal.str_pad((string) ($akhir ? ((int) substr($akhir, -3)) + 1 : 1), 3, '0', STR_PAD_LEFT);
    }

    public function protocol(): BelongsTo { return $this->belongsTo(PlantProtocol::class, 'plant_protocol_id'); }
    public function outputItem(): BelongsTo { return $this->belongsTo(Item::class, 'output_item_id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function pic(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function logs(): HasMany { return $this->hasMany(NurseryLog::class)->orderByDesc('done_on')->orderByDesc('id'); }
    public function harvests(): HasMany { return $this->hasMany(NurseryHarvest::class)->orderByDesc('harvested_on')->orderByDesc('id'); }

    /* ---------- Populasi ---------- */

    /** Populasi pada akhir tanggal tertentu (null = sekarang). */
    public function populasi(?string $tanggal = null): array
    {
        $logs = $this->relationLoaded('logs') ? $this->logs : $this->logs()->get();
        $panen = $this->relationLoaded('harvests') ? $this->harvests : $this->harvests()->get();
        if ($tanggal) {
            $logs = $logs->filter(fn ($l) => $l->done_on->toDateString() <= $tanggal);
            $panen = $panen->filter(fn ($h) => $h->harvested_on->toDateString() <= $tanggal);
        }
        $hitung = $logs->whereNotNull('germinated_qty')->sortBy([['done_on', 'desc'], ['id', 'desc']])->first();
        $tumbuh = $hitung ? (int) $hitung->germinated_qty : null;
        $mati = (int) $logs->sum('dead_qty');
        $afkir = (int) $logs->sum('cull_qty');
        $dipanen = (int) $panen->sum('qty');
        $dasar = $tumbuh ?? (int) $this->sown_qty;

        return [
            'tanam' => (int) $this->sown_qty,
            'tumbuh' => $tumbuh,
            'tidak_tumbuh' => $tumbuh !== null ? max(0, (int) $this->sown_qty - $tumbuh) : 0,
            'mati' => $mati,
            'afkir' => $afkir,
            'dipanen' => $dipanen,
            'hidup' => max(0, $dasar - $mati - $afkir - $dipanen),
            'daya_tumbuh' => $tumbuh !== null && $this->sown_qty > 0 ? round($tumbuh / $this->sown_qty * 100, 1) : null,
            'jadi' => $this->sown_qty > 0 ? round(($dipanen + max(0, $dasar - $mati - $afkir - $dipanen)) / $this->sown_qty * 100, 1) : 0,
        ];
    }

    public function hidup(): int
    {
        return $this->populasi()['hidup'];
    }

    public function umurHari(): int
    {
        $akhir = $this->closed_on ?? CarbonImmutable::today();

        return max(0, (int) $this->sown_on->diffInDays($akhir));
    }

    /* ---------- Biaya ---------- */

    /** Overhead dari tanggal semai sampai $sampai (inklusif): Σ bibit hidup per hari × tarif. */
    public function overhead(?string $sampai = null): float
    {
        $tarif = (float) $this->overhead_rate;
        if ($tarif <= 0) {
            return 0.0;
        }
        $mulai = CarbonImmutable::parse($this->sown_on);
        $akhir = CarbonImmutable::parse($sampai ?? ($this->closed_on?->toDateString() ?? today()->toDateString()));
        if ($akhir->lt($mulai)) {
            return 0.0;
        }
        $this->loadMissing(['logs', 'harvests']);
        $total = 0.0;
        // Populasi hanya berubah di tanggal yang ada catatannya; hitung per rentang agar cepat.
        $titik = collect([$mulai->toDateString()])
            ->merge($this->logs->map(fn ($l) => $l->done_on->toDateString()))
            ->merge($this->harvests->map(fn ($h) => $h->harvested_on->toDateString()))
            ->filter(fn ($t) => $t >= $mulai->toDateString() && $t <= $akhir->toDateString())
            ->unique()->sort()->values();
        foreach ($titik as $i => $t) {
            $ujung = isset($titik[$i + 1]) ? CarbonImmutable::parse($titik[$i + 1])->subDay() : $akhir;
            $hari = (int) CarbonImmutable::parse($t)->diffInDays($ujung) + 1;
            // Bibit yang dipanen pada hari itu masih dihitung untuk hari itu (biaya sudah ikut terbebankan saat panen).
            $panenHariItu = (int) $this->harvests->filter(fn ($h) => $h->harvested_on->toDateString() === $t)->sum('qty');
            $total += ($this->populasi($t)['hidup'] * $hari + $panenHariItu) * $tarif;
        }

        return round($total, 2);
    }

    public function rincianBiaya(?string $sampai = null): array
    {
        $this->loadMissing(['logs', 'harvests']);
        $logs = $sampai ? $this->logs->filter(fn ($l) => $l->done_on->toDateString() <= $sampai) : $this->logs;
        $semai = (float) $logs->where('activity', 'Semai / tanam')->sum('material_cost');
        $rawat = (float) $logs->where('activity', '!=', 'Semai / tanam')->sum('material_cost');
        $tenaga = (float) $logs->sum('labor_cost');
        $overhead = $this->overhead($sampai);
        $total = $semai + $rawat + $tenaga + $overhead;
        $dibebankan = (float) $this->harvested_cost;
        $sisa = max(0, $total - $dibebankan);
        $hidup = $this->populasi($sampai)['hidup'];

        return [
            'semai' => $semai, 'perawatan' => $rawat, 'tenaga' => $tenaga, 'overhead' => $overhead, 'total' => $total,
            'dibebankan' => $dibebankan, 'sisa' => $sisa, 'hidup' => $hidup,
            'per_bibit' => $hidup > 0 ? round($sisa / $hidup, 2) : 0,
        ];
    }

    /* ---------- Aksi ---------- */

    /**
     * Catat kegiatan. $data: done_on, activity, stage_to, germinated_qty, dead_qty, cull_qty,
     * labor_people, labor_hours, photos, notes, bahan = [[item_id, qty], ...] (keluar dari stok lokasi batch).
     */
    public function catatKegiatan(array $data): NurseryLog
    {
        if ($this->status !== 'Berjalan') {
            throw new RuntimeException('Batch sudah ditutup.');
        }
        $tanggal = $data['done_on'] ?? today()->toDateString();
        if ($tanggal < $this->sown_on->toDateString()) {
            throw new RuntimeException('Tanggal kegiatan tidak boleh sebelum tanggal semai.');
        }
        $pop = $this->populasi();
        $dasar = isset($data['germinated_qty']) && $data['germinated_qty'] !== null && $data['germinated_qty'] !== ''
            ? (int) $data['germinated_qty'] - $pop['mati'] - $pop['afkir'] - $pop['dipanen']
            : $pop['hidup'];
        if (isset($data['germinated_qty']) && $data['germinated_qty'] !== null && $data['germinated_qty'] !== '' && (int) $data['germinated_qty'] > $this->sown_qty) {
            throw new RuntimeException('Jumlah tumbuh tidak boleh melebihi jumlah tanam ('.$this->sown_qty.').');
        }
        $kurang = (int) ($data['dead_qty'] ?? 0) + (int) ($data['cull_qty'] ?? 0);
        if ($kurang > max(0, $dasar)) {
            throw new RuntimeException('Jumlah mati + afkir ('.$kurang.') melebihi bibit hidup ('.max(0, $dasar).').');
        }

        return DB::transaction(function () use ($data, $tanggal) {
            $g = $this->warehouse;
            $jam = (float) ($data['labor_hours'] ?? 0);
            $orang = (int) ($data['labor_people'] ?? 0);
            $log = $this->logs()->create([
                'done_on' => $tanggal,
                'activity' => $data['activity'] ?? 'Lainnya',
                'stage_to' => filled($data['stage_to'] ?? null) && $data['stage_to'] !== $this->stage ? $data['stage_to'] : null,
                'germinated_qty' => filled($data['germinated_qty'] ?? null) ? (int) $data['germinated_qty'] : null,
                'dead_qty' => (int) ($data['dead_qty'] ?? 0),
                'cull_qty' => (int) ($data['cull_qty'] ?? 0),
                'labor_people' => $orang,
                'labor_hours' => $jam,
                'labor_cost' => (int) round($orang * $jam * (int) ($g?->labor_rate_hour ?? 0)),
                'photos' => array_values(array_filter((array) ($data['photos'] ?? []))),
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);
            $biaya = 0.0;
            foreach ((array) ($data['bahan'] ?? []) as $b) {
                $qty = round((float) ($b['qty'] ?? 0), 3);
                if (empty($b['item_id']) || $qty <= 0) {
                    continue;
                }
                $item = Item::query()->findOrFail($b['item_id']);
                $hpp = (float) $item->avg_cost;
                Stok::catat($item, $this->warehouse_id, -$qty, 'Pakai pembibitan', sumber: $this, catatan: $this->code.' · '.$log->activity, tanggal: $tanggal);
                $log->items()->create(['item_id' => $item->id, 'qty' => $qty, 'unit_cost' => $hpp]);
                $biaya += $qty * $hpp;
            }
            $log->forceFill(['material_cost' => round($biaya, 2)])->save();

            $ubah = [];
            if ($log->stage_to) {
                $ubah['stage'] = $log->stage_to;
            }
            if ($log->germinated_qty !== null) {
                $ubah['germinated_qty'] = $log->germinated_qty;
            }
            if ($ubah) {
                $this->forceFill($ubah)->save();
            }
            Cache::forget('pembibitan:jadwal');
            $this->unsetRelation('logs');

            return $log;
        });
    }

    /** Panen bibit siap jual ke stok. HPP = biaya belum dibebankan ÷ bibit hidup pada tanggal panen. */
    public function panen(int $item, int $qty, string $grade = 'A', ?string $tanggal = null, ?int $gudang = null, ?string $catatan = null): NurseryHarvest
    {
        if ($this->status !== 'Berjalan') {
            throw new RuntimeException('Batch sudah ditutup.');
        }
        $tanggal ??= today()->toDateString();
        $this->load(['logs', 'harvests']);
        $b = $this->rincianBiaya($tanggal);
        if ($qty <= 0 || $qty > $b['hidup']) {
            throw new RuntimeException('Jumlah panen harus 1 sampai '.$b['hidup'].' bibit (bibit hidup pada tanggal itu).');
        }

        return DB::transaction(function () use ($item, $qty, $grade, $tanggal, $gudang, $catatan, $b) {
            $hpp = $b['per_bibit'];
            $gudang ??= $this->warehouse_id;
            $h = $this->harvests()->create([
                'harvested_on' => $tanggal, 'item_id' => $item, 'warehouse_id' => $gudang, 'grade' => $grade,
                'qty' => $qty, 'unit_cost' => $hpp, 'total_cost' => round($hpp * $qty, 2), 'notes' => $catatan, 'created_by' => auth()->id(),
            ]);
            \App\Support\Aktivitas::aksi('Pembibitan', 'Panen '.$qty.' bibit grade '.$grade.' dari '.$this->code, $this, ['Jumlah' => $qty, 'HPP per bibit' => $hpp]);
            Stok::catat($item, $gudang, $qty, 'Hasil pembibitan', hargaPokok: $hpp, sumber: $this,
                catatan: $this->code.' · grade '.$grade, tanggal: $tanggal);
            $this->forceFill(['harvested_cost' => round((float) $this->harvested_cost + $hpp * $qty, 2)])->save();
            $this->load(['logs', 'harvests']);
            if ($this->hidup() === 0) {
                $this->forceFill(['status' => 'Selesai', 'closed_on' => $tanggal, 'stage' => 'Selesai'])->save();
            }

            return $h;
        });
    }

    public function tutup(string $status, ?string $tanggal = null, ?string $catatan = null): void
    {
        \App\Support\Aktivitas::aksi('Pembibitan', 'Batch '.$this->code.' ditutup: '.$status, $this, ['Sisa bibit hidup' => $this->hidup(), 'Catatan' => $catatan]);
        $this->forceFill([
            'status' => $status, 'closed_on' => $tanggal ?? today()->toDateString(),
            'notes' => trim(($this->notes ? $this->notes."\n" : '').($catatan ? 'Ditutup: '.$catatan : '')) ?: null,
        ])->save();
    }

    /* ---------- Jadwal perawatan ---------- */

    /**
     * Jadwal dari protokol. Satu jadwal dianggap selesai bila ada kegiatan sejenis
     * pada tanggal jatuh tempo atau setelahnya, sebelum jadwal berikutnya.
     *
     * @return list<array{kegiatan:string,tanggal:string,hari_ke:int,selesai:bool,catatan:?string}>
     */
    public function jadwal(int $kedepanHari = 14): array
    {
        if ($this->status !== 'Berjalan') {
            return [];
        }
        $p = $this->relationLoaded('protocol') ? $this->protocol : $this->protocol()->first();
        $this->loadMissing('logs');
        $batas = min($p?->lamaHari() ?: 365, $this->umurHari() + $kedepanHari);
        $out = [];
        foreach ((array) ($p?->care ?? []) as $a) {
            $keg = (string) ($a['kegiatan'] ?? '');
            $tiap = max(0, (int) ($a['tiap_hari'] ?? 0));
            $mulai = max(0, (int) ($a['mulai_hari'] ?? 0));
            $sampai = filled($a['sampai_hari'] ?? null) ? (int) $a['sampai_hari'] : $batas;
            if ($keg === '') {
                continue;
            }
            $hari = [];
            for ($d = $mulai; $d <= min($sampai, $batas); $d += max(1, $tiap)) {
                $hari[] = $d;
                if ($tiap === 0) {
                    break;
                }
            }
            foreach ($hari as $i => $d) {
                $tgl = $this->sown_on->copy()->addDays($d)->toDateString();
                $berikut = isset($hari[$i + 1]) ? $this->sown_on->copy()->addDays($hari[$i + 1])->toDateString() : '9999-12-31';
                $selesai = $this->logs->contains(fn ($l) => $l->activity === $keg && $l->done_on->toDateString() >= $tgl && $l->done_on->toDateString() < $berikut);
                $out[] = ['kegiatan' => $keg, 'tanggal' => $tgl, 'hari_ke' => $d, 'selesai' => $selesai, 'catatan' => $a['catatan'] ?? null];
            }
        }
        usort($out, fn ($a, $b) => [$a['tanggal'], $a['kegiatan']] <=> [$b['tanggal'], $b['kegiatan']]);

        return $out;
    }

    /** Jadwal yang jatuh tempo hari ini atau terlambat, semua batch berjalan. Dicache 5 menit (array). */
    public static function jadwalJatuhTempo(): array
    {
        return Cache::remember('pembibitan:jadwal', 300, function () {
            $hari = today()->toDateString();
            $out = [];
            foreach (static::query()->where('status', 'Berjalan')->with(['protocol', 'logs', 'warehouse'])->get() as $b) {
                // Per kegiatan cukup satu pengingat: jadwal terakhir yang belum dikerjakan, plus berapa kali terlewat.
                $per = [];
                foreach ($b->jadwal(0) as $j) {
                    if (! $j['selesai'] && $j['tanggal'] <= $hari) {
                        $lewat = ($per[$j['kegiatan']]['terlewat'] ?? 0) + 1;
                        $per[$j['kegiatan']] = $j + ['batch_id' => $b->id, 'kode' => $b->code, 'tanaman' => $b->protocol?->nama_lengkap,
                            'lokasi' => trim(($b->warehouse?->name ?? '').($b->spot ? ' · '.$b->spot : '')), 'terlewat' => $lewat];
                    }
                }
                foreach ($per as $j) {
                    $j['terlambat'] = $j['terlewat'] > 1 || $j['tanggal'] < $hari;
                    $out[] = $j;
                }
            }
            usort($out, fn ($a, $b) => [$a['tanggal'], $a['kode']] <=> [$b['tanggal'], $b['kode']]);

            return $out;
        });
    }
}
