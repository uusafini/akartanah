<?php

namespace App\Support;

use App\Models\Account;
use App\Models\CashTransaction;
use App\Models\FixedAsset;
use App\Models\Journal;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Setting;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Mesin pembukuan berpasangan. Semua jurnal otomatis memakai source_key sehingga aman diposting ulang.
 * Pengaturan disimpan di Setting "keuangan": mulai, tutup_sampai, akun_tunai, akun_transfer, akun_kanal, saldo_awal.
 */
class Pembukuan
{
    public const MULAI_BAWAAN = '2027-01-01';

    /* ---------- Pengaturan ---------- */

    public static function aktif(): bool
    {
        return Cache::rememberForever('keuangan:aktif', fn () => Schema::hasTable('journals') && Schema::hasTable('accounts'));
    }

    public static function cfg(): array
    {
        return array_merge(['mulai' => self::MULAI_BAWAAN, 'tutup_sampai' => null, 'akun_kanal' => [], 'saldo_awal' => []], (array) Setting::ambil('keuangan', []));
    }

    public static function simpanCfg(array $ubah): void
    {
        Setting::simpan('keuangan', array_merge(self::cfg(), $ubah));
    }

    public static function mulai(): string
    {
        return substr((string) (self::cfg()['mulai'] ?: self::MULAI_BAWAAN), 0, 10);
    }

    public static function tutupSampai(): ?string
    {
        $t = self::cfg()['tutup_sampai'] ?? null;

        return $t ? substr((string) $t, 0, 10) : null;
    }

    public static function terkunci(string $tanggal): bool
    {
        $t = self::tutupSampai();

        return $t !== null && $tanggal <= $t;
    }

    /** id akun menurut kunci sistem. */
    public static function akun(string $kunci): int
    {
        $peta = Cache::remember('keuangan:akun', 600, fn () => Account::query()->whereNotNull('key')->pluck('id', 'key')->all());
        if (! isset($peta[$kunci])) {
            Cache::forget('keuangan:akun');
            $peta = Account::query()->whereNotNull('key')->pluck('id', 'key')->all();
        }

        return $peta[$kunci] ?? throw new RuntimeException("Akun sistem '{$kunci}' tidak ditemukan.");
    }

    public static function akunTunai(): int
    {
        return (int) (self::cfg()['akun_tunai'] ?? 0) ?: self::akun('kas');
    }

    public static function akunTransfer(): int
    {
        return (int) (self::cfg()['akun_transfer'] ?? 0) ?: self::akun('bank');
    }

    /** Akun kas tempat uang penjualan masuk, menurut kanal pesanan. */
    public static function akunKanal(Order $o): int
    {
        $peta = (array) (self::cfg()['akun_kanal'] ?? []);
        if (! empty($peta[$o->channel])) {
            return (int) $peta[$o->channel];
        }
        if ($o->channel === 'marketplace') {
            return self::akun('marketplace');
        }
        $cara = strtolower((string) $o->payment_method);

        return str_contains($cara, 'tunai') || str_contains($cara, 'cod') || $o->channel === 'toko' ? self::akunTunai() : self::akunTransfer();
    }

    /* ---------- Posting ---------- */

    /** Tanggal posting untuk jurnal otomatis; null bila sebelum pembukuan dimulai. Periode terkunci digeser ke hari pertama yang terbuka. */
    public static function tanggalPosting(string $tanggal): ?string
    {
        if ($tanggal < self::mulai()) {
            return null;
        }
        $t = self::tutupSampai();

        return $t && $tanggal <= $t ? CarbonImmutable::parse($t)->addDay()->toDateString() : $tanggal;
    }

    public static function nomorBaru(string $tanggal): string
    {
        $awal = 'JU-'.CarbonImmutable::parse($tanggal)->format('ym').'-';
        $akhir = Journal::query()->where('number', 'like', $awal.'%')->orderByDesc('number')->value('number');

        return $awal.str_pad((string) ($akhir ? ((int) substr($akhir, -4)) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Buat atau ganti jurnal. $baris = [[account_id, debit, credit, memo?], ...] (rupiah bulat).
     * Baris nol dibuang; jurnal tanpa baris dihapus.
     */
    public static function posting(?string $kunci, string $tanggal, string $jenis, string $uraian, array $baris, ?Model $sumber = null, bool $abaikanKunci = false): ?Journal
    {
        $baris = array_values(array_filter(array_map(fn ($b) => [(int) $b[0], (int) round($b[1] ?? 0), (int) round($b[2] ?? 0), $b[3] ?? null], $baris), fn ($b) => $b[1] > 0 || $b[2] > 0));
        $d = array_sum(array_column($baris, 1));
        $k = array_sum(array_column($baris, 2));
        if ($d !== $k) {
            throw new RuntimeException("Jurnal tidak seimbang: debit {$d}, kredit {$k}.");
        }
        if (! $abaikanKunci && $jenis !== 'Otomatis' && $jenis !== 'Penyusutan' && self::terkunci($tanggal)) {
            throw new RuntimeException('Periode sampai '.CarbonImmutable::parse(self::tutupSampai())->translatedFormat('j F Y').' sudah ditutup.');
        }

        return DB::transaction(function () use ($kunci, $tanggal, $jenis, $uraian, $baris, $sumber, $d) {
            $j = $kunci ? Journal::query()->where('source_key', $kunci)->first() : null;
            if (! $baris) {
                $j?->delete();

                return null;
            }
            $data = ['date' => $tanggal, 'kind' => $jenis, 'description' => mb_substr($uraian, 0, 250), 'amount' => $d,
                'source_type' => $sumber?->getMorphClass(), 'source_id' => $sumber?->getKey()];
            if (\Illuminate\Support\Facades\Schema::hasColumn('journals', 'branch_id')) {
                $data['branch_id'] = ($j && ! $sumber) ? ($j->branch_id ?? self::cabangDari(null)) : self::cabangDari($sumber);
            }
            if ($j) {
                if ($j->date->format('ym') !== CarbonImmutable::parse($tanggal)->format('ym')) {
                    $data['number'] = self::nomorBaru($tanggal);
                }
                $j->forceFill($data)->save();
                $j->lines()->delete();
            } else {
                $j = Journal::query()->create($data + ['number' => self::nomorBaru($tanggal), 'source_key' => $kunci, 'created_by' => auth()->id()]);
            }
            foreach ($baris as [$akun, $debit, $kredit, $memo]) {
                $j->lines()->create(['account_id' => $akun, 'debit' => $debit, 'credit' => $kredit, 'memo' => $memo ? mb_substr($memo, 0, 250) : null]);
            }

            return $j;
        });
    }

    /**
     * Cabang sebuah transaksi: dari kolom cabang sumbernya, atau dari cabang gudangnya (stok, pesanan, pembelian,
     * produksi, bibit); pembayaran nota mengikuti notanya. Bila tidak diketahui: Kantor Pusat.
     */
    public static function cabangDari(?Model $sumber): ?int
    {
        if ($sumber) {
            if (isset($sumber->branch_id) && $sumber->branch_id) {
                return (int) $sumber->branch_id;
            }
            $gudang = $sumber->warehouse_id ?? ($sumber instanceof \App\Models\PurchasePayment ? $sumber->purchase?->warehouse_id : null);
            if ($gudang && ($c = \App\Models\Warehouse::query()->whereKey($gudang)->value('branch_id'))) {
                return (int) $c;
            }
        }

        return \App\Models\Branch::pusatId();
    }

    public static function hapus(string $kunci): void
    {
        Journal::query()->where('source_key', $kunci)->first()?->delete();
    }

    /** Jalankan fungsi posting tanpa menggagalkan transaksi asal; galat dicatat di log. */
    public static function aman(callable $f): void
    {
        if (! self::aktif()) {
            return;
        }
        try {
            $f();
        } catch (\Throwable $e) {
            Log::error('Pembukuan: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
        }
    }

    /* ---------- Sumber: mutasi stok ---------- */

    public static function mutasiStok(StockMovement $m): void
    {
        $kunci = 'stok:'.$m->id;
        $tgl = self::tanggalPosting($m->moved_on->toDateString());
        $nilai = (int) round(abs((float) $m->qty) * (float) $m->unit_cost);
        $masuk = (float) $m->qty > 0;
        $pasangan = match ($m->type) {
            'Penjualan', 'Batal jual' => 'hpp',
            'Pembelian masuk', 'Retur ke pemasok' => 'hutang_usaha',
            'Pakai produksi', 'Hasil produksi', 'Pakai pembibitan', 'Hasil pembibitan' => 'alokasi_produksi',
            'Penyesuaian', 'Opname', 'Rusak' => 'selisih_persediaan',
            default => null,
        };
        if (! $tgl || ! $pasangan || $nilai <= 0) {
            self::hapus($kunci);

            return;
        }
        $m->loadMissing('item');
        $persediaan = self::akun('persediaan');
        $lawan = self::akun($pasangan);
        $uraian = $m->type.' · '.($m->item?->name ?? 'barang').($m->note ? ' · '.$m->note : '');
        self::posting($kunci, $tgl, 'Otomatis', $uraian, $masuk
            ? [[$persediaan, $nilai, 0], [$lawan, 0, $nilai]]
            : [[$lawan, $nilai, 0], [$persediaan, 0, $nilai]], $m);
    }

    /* ---------- Sumber: pesanan ---------- */

    public static function sudahDibayar(Order $o): bool
    {
        return $o->paid_at !== null || in_array($o->status, ['Dibayar', 'Dikemas', 'Dikirim', 'Selesai'], true);
    }

    public static function pesanan(Order $o): void
    {
        $bayar = 'jual:'.$o->id.':bayar';
        $batal = 'jual:'.$o->id.':batal';
        $dibayar = self::sudahDibayar($o) || ($o->status === 'Dibatalkan' && $o->paid_at !== null);
        $tglBayar = ($o->paid_at ?? $o->updated_at ?? now())->toDateString();
        $tgl = $dibayar ? self::tanggalPosting($tglBayar) : null;
        if (! $tgl || (int) $o->total <= 0 || $o->trashed()) {
            self::hapus($bayar);
            self::hapus($batal);

            return;
        }
        $kas = self::akunKanal($o);
        $ongkir = (int) $o->shipping;
        $pajak = (int) $o->tax;
        $jual = (int) $o->total - $ongkir - $pajak;
        $baris = [[$kas, (int) $o->total, 0], [self::akun('penjualan'), 0, max(0, $jual)], [self::akun('pendapatan_ongkir'), 0, $ongkir], [self::akun('ppn_keluaran'), 0, $pajak]];
        if ($jual < 0) {
            $baris[1] = [self::akun('penjualan'), -$jual, 0];
        }
        $uraian = 'Penjualan '.$o->number.' ('.$o->channel.')';
        self::posting($bayar, $tgl, 'Otomatis', $uraian, $baris, $o);

        if ($o->status === 'Dibatalkan') {
            $tglBatal = self::tanggalPosting(($o->updated_at ?? now())->toDateString()) ?? $tgl;
            self::posting($batal, max($tglBatal, $tgl), 'Otomatis', 'Pengembalian dana '.$o->number.' (dibatalkan)',
                array_map(fn ($b) => [$b[0], $b[2], $b[1]], $baris), $o);
        } else {
            self::hapus($batal);
        }
    }

    /* ---------- Sumber: pembelian & hutang ---------- */

    public static function pembayaranBeli(PurchasePayment $p): void
    {
        $kunci = 'bayarbeli:'.$p->id;
        $tgl = self::tanggalPosting($p->paid_on->toDateString());
        if (! $tgl || (int) $p->amount <= 0) {
            self::hapus($kunci);

            return;
        }
        $p->loadMissing('purchase.supplier');
        $kas = (int) $p->cash_account_id ?: ($p->method === 'Tunai' ? self::akunTunai() : self::akunTransfer());
        self::posting($kunci, $tgl, 'Otomatis', 'Bayar '.$p->purchase?->number.' · '.$p->purchase?->supplier?->name,
            [[self::akun('hutang_usaha'), (int) $p->amount, 0], [$kas, 0, (int) $p->amount]], $p);
    }

    /** Setelah nota diterima lengkap: PPN masukan dan selisih pembulatan agar hutang = total nota. */
    public static function penyesuaianBeli(Purchase $b): void
    {
        $kunci = 'beli:'.$b->id.':sesuai';
        if ($b->is_cancelled || $b->receive_status !== 'Diterima' || $b->purchased_on->toDateString() < self::mulai()) {
            self::hapus($kunci);

            return;
        }
        $diterima = (int) StockMovement::query()->where('reference_type', $b->getMorphClass())->where('reference_id', $b->id)
            ->where('type', 'Pembelian masuk')->get()->sum(fn ($m) => (int) round(abs((float) $m->qty) * (float) $m->unit_cost));
        $pajak = (int) $b->tax;
        $selisih = (int) $b->total - $pajak - $diterima;
        $tgl = self::tanggalPosting(StockMovement::query()->where('reference_type', $b->getMorphClass())->where('reference_id', $b->id)->max('moved_on') ?? $b->purchased_on->toDateString());
        if (! $tgl) {
            return;
        }
        $baris = [[self::akun('ppn_masukan'), $pajak, 0]];
        $baris[] = $selisih >= 0 ? [self::akun('selisih_pembelian'), $selisih, 0] : [self::akun('selisih_pembelian'), 0, -$selisih];
        $baris[] = [self::akun('hutang_usaha'), 0, $pajak + $selisih];
        if ($pajak + $selisih < 0) {
            $baris[2] = [self::akun('hutang_usaha'), -($pajak + $selisih), 0];
        }
        self::posting($kunci, $tgl, 'Otomatis', 'Penyesuaian nota '.$b->number.' (PPN & pembulatan)', $baris, $b);
    }

    /* ---------- Sumber: uang masuk / keluar / pindah ---------- */

    public static function kas(CashTransaction $t, bool $abaikanKunci = false): void
    {
        $kunci = 'kas:'.$t->id;
        $n = (int) $t->amount;
        $baris = match ($t->type) {
            'Masuk' => [[$t->cash_account_id, $n, 0], [$t->category_account_id, 0, $n]],
            'Keluar' => [[$t->category_account_id, $n, 0], [$t->cash_account_id, 0, $n]],
            'Pindah' => [[$t->to_account_id, $n, 0], [$t->cash_account_id, 0, $n]],
        };
        $jenis = ['Masuk' => 'Uang masuk', 'Keluar' => 'Uang keluar', 'Pindah' => 'Pindah dana'][$t->type];
        $j = self::posting($kunci, $t->date->toDateString(), $jenis, $t->description.($t->party ? ' · '.$t->party : ''), $baris, $t, $abaikanKunci);
        if ($j && (int) $t->journal_id !== $j->id) {
            $t->forceFill(['journal_id' => $j->id])->saveQuietly();
        }
    }

    /* ---------- Sumber: aset tetap ---------- */

    public static function aset(FixedAsset $a): void
    {
        $beli = 'aset:'.$a->id.':beli';
        $lepas = 'aset:'.$a->id.':lepas';
        $tgl = $a->funding !== 'Saldo awal' ? self::tanggalPosting($a->acquired_on->toDateString()) : null;
        if ($tgl) {
            $lawan = $a->funding === 'Hutang' ? self::akun('hutang_lain') : ((int) $a->cash_account_id ?: self::akunTransfer());
            self::posting($beli, $tgl, 'Otomatis', 'Perolehan aset: '.$a->name, [[self::akun('aset_tetap'), (int) $a->cost, 0], [$lawan, 0, (int) $a->cost]], $a);
        } else {
            self::hapus($beli);
        }
        // hapus jurnal penyusutan yang sudah tidak berlaku (mis. tanggal/nilai aset diubah)
        Journal::query()->where('source_key', 'like', 'susut:'.$a->id.':%')->get()->each->delete();
        self::susutkan(null, $a);
        if ($a->disposed_on && ($tglLepas = self::tanggalPosting($a->disposed_on->toDateString()))) {
            $akum = $a->akumulasi($a->disposed_on->copy()->subMonth()->toDateString());
            $hasil = (int) $a->disposal_amount;
            $rugi = (int) $a->cost - $akum - $hasil;
            $baris = [[(int) $a->disposal_account_id ?: self::akunTunai(), $hasil, 0], [self::akun('akumulasi'), $akum, 0], [self::akun('aset_tetap'), 0, (int) $a->cost]];
            $baris[] = $rugi >= 0 ? [self::akun('pelepasan_aset'), $rugi, 0] : [self::akun('pelepasan_aset'), 0, -$rugi];
            self::posting($lepas, $tglLepas, 'Otomatis', 'Pelepasan aset: '.$a->name, $baris, $a);
        } else {
            self::hapus($lepas);
        }
    }

    /** Posting penyusutan per bulan sampai akhir bulan lalu (atau $sampai). */
    public static function susutkan(?string $sampai = null, ?FixedAsset $hanya = null): int
    {
        if (! self::aktif()) {
            return 0;
        }
        $batas = CarbonImmutable::parse($sampai ?? today()->startOfMonth()->subDay()->toDateString())->endOfMonth();
        $mulai = CarbonImmutable::parse(self::mulai())->startOfMonth();
        $n = 0;
        foreach ($hanya ? [$hanya] : FixedAsset::query()->get() as $a) {
            $awal = max($mulai, CarbonImmutable::parse($a->acquired_on)->startOfMonth()->addMonth());
            for ($bln = $awal; $bln->lte($batas->startOfMonth()); $bln = $bln->addMonth()) {
                $akhirBln = $bln->endOfMonth()->toDateString();
                $jumlah = $a->akumulasi($akhirBln) - $a->akumulasi($bln->subMonth()->endOfMonth()->toDateString());
                $kunci = 'susut:'.$a->id.':'.$bln->format('Y-m');
                if ($jumlah <= 0) {
                    continue;
                }
                if (! Journal::query()->where('source_key', $kunci)->exists()) {
                    self::posting($kunci, $akhirBln, 'Penyusutan', 'Penyusutan '.$bln->translatedFormat('F Y').' · '.$a->name,
                        [[self::akun('beban_penyusutan'), $jumlah, 0], [self::akun('akumulasi'), 0, $jumlah]], $a);
                    $n++;
                }
            }
        }

        return $n;
    }

    /* ---------- Saldo awal ---------- */

    /** Saran nilai saldo awal dari data yang ada. */
    public static function saranSaldoAwal(): array
    {
        $mulai = self::mulai();
        $hutang = 0;
        foreach (Purchase::query()->where('is_cancelled', false)->whereDate('purchased_on', '<', $mulai)->with('payments')->get() as $b) {
            $hutang += max(0, (int) $b->total - (int) $b->payments->filter(fn ($p) => $p->paid_on->toDateString() < $mulai)->sum('amount'));
        }

        return ['persediaan' => self::nilaiStokPada($mulai), 'hutang_usaha' => $hutang];
    }

    /** Nilai stok pada awal tanggal: nilai sekarang dikurangi mutasi sejak tanggal itu. */
    public static function nilaiStokPada(string $tanggal): int
    {
        $sekarang = self::nilaiStokGudang();
        $sejak = (float) StockMovement::query()->whereDate('moved_on', '>=', $tanggal)->whereNotIn('type', ['Transfer keluar', 'Transfer masuk'])
            ->selectRaw('COALESCE(SUM(qty * unit_cost), 0) as n')->value('n');

        return max(0, (int) round($sekarang - $sejak));
    }

    public static function nilaiStokGudang(): int
    {
        return (int) round((float) DB::table('stock_levels')->join('items', 'items.id', '=', 'stock_levels.item_id')
            ->selectRaw('COALESCE(SUM(stock_levels.qty * items.avg_cost), 0) as n')->value('n'));
    }

    /** $isian = [account_id => jumlah] (saldo normal). Modal dihitung sebagai penyeimbang. */
    public static function simpanSaldoAwal(array $isian): ?Journal
    {
        $mulai = self::mulai();
        $akun = Account::query()->whereIn('id', array_keys($isian))->get()->keyBy('id');
        $baris = [];
        foreach ($isian as $id => $n) {
            $n = (int) $n;
            if (! $n || ! isset($akun[$id]) || $akun[$id]->key === 'modal') {
                continue;
            }
            $debit = $akun[$id]->normalDebit();
            $baris[] = ($debit xor $n < 0) ? [$id, abs($n), 0] : [$id, 0, abs($n)];
        }
        foreach (FixedAsset::query()->where('funding', 'Saldo awal')->whereDate('acquired_on', '<', $mulai)->get() as $a) {
            $baris[] = [self::akun('aset_tetap'), (int) $a->cost, 0, $a->name];
            $akum = $a->akumulasi(CarbonImmutable::parse($mulai)->subDay()->toDateString());
            $baris[] = [self::akun('akumulasi'), 0, $akum, $a->name];
        }
        $selisih = array_sum(array_column($baris, 1)) - array_sum(array_column($baris, 2));
        $baris[] = $selisih >= 0 ? [self::akun('modal'), 0, $selisih] : [self::akun('modal'), -$selisih, 0];
        self::simpanCfg(['saldo_awal' => $isian]);

        return self::posting('saldo-awal', $mulai, 'Saldo awal', 'Saldo awal per '.CarbonImmutable::parse($mulai)->translatedFormat('j F Y'), $baris, null, true);
    }

    /* ---------- Sinkron menyeluruh ---------- */

    public static function sinkronSemua(): array
    {
        $mulai = self::mulai();
        $hit = ['stok' => 0, 'pesanan' => 0, 'bayar' => 0, 'nota' => 0, 'kas' => 0, 'aset' => 0];
        StockMovement::query()->whereDate('moved_on', '>=', $mulai)->with('item')->chunkById(300, function ($ms) use (&$hit) {
            foreach ($ms as $m) {
                self::mutasiStok($m);
                $hit['stok']++;
            }
        });
        Order::query()->where(fn ($q) => $q->whereNotNull('paid_at')->orWhereIn('status', ['Dibayar', 'Dikemas', 'Dikirim', 'Selesai', 'Dibatalkan']))
            ->chunkById(300, function ($os) use (&$hit) {
                foreach ($os as $o) {
                    self::pesanan($o);
                    $hit['pesanan']++;
                }
            });
        foreach (PurchasePayment::query()->whereDate('paid_on', '>=', $mulai)->get() as $p) {
            self::pembayaranBeli($p);
            $hit['bayar']++;
        }
        foreach (Purchase::query()->whereDate('purchased_on', '>=', $mulai)->get() as $b) {
            self::penyesuaianBeli($b);
            $hit['nota']++;
        }
        foreach (CashTransaction::query()->get() as $t) {
            self::kas($t, true);
            $hit['kas']++;
        }
        foreach (FixedAsset::query()->get() as $a) {
            self::aset($a);
            $hit['aset']++;
        }
        if (! empty(self::cfg()['saldo_awal'])) {
            self::simpanSaldoAwal((array) self::cfg()['saldo_awal']);
        }

        return $hit;
    }

    /* ---------- Saldo & laporan ---------- */

    /** Saldo per akun (debit − kredit) dalam rentang tanggal. @return array<int,int> */
    public static function saldoAkun(?string $dari, string $sampai, ?int $cabang = null): array
    {
        return DB::table('journal_lines')->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
            ->when($cabang, fn ($q) => $q->where('journals.branch_id', $cabang))
            ->when($dari, fn ($q) => $q->whereDate('journals.date', '>=', $dari))
            ->whereDate('journals.date', '<=', $sampai)
            ->groupBy('journal_lines.account_id')
            ->selectRaw('journal_lines.account_id as a, SUM(journal_lines.debit) - SUM(journal_lines.credit) as s')
            ->pluck('s', 'a')->map(fn ($s) => (int) $s)->all();
    }

    /** Nilai tampil sesuai saldo normal akun. */
    public static function nilai(Account $a, int $debitMinusKredit): int
    {
        $normalDebit = in_array($a->type, ['Aset', 'Beban'], true);

        return $normalDebit ? $debitMinusKredit : -$debitMinusKredit;
    }

    public static function labaRugi(string $dari, string $sampai, ?int $cabang = null): array
    {
        $saldo = self::saldoAkun($dari, $sampai, $cabang);
        $akun = Account::query()->whereIn('type', ['Pendapatan', 'Beban'])->orderBy('code')->get();
        $kel = [];
        foreach ($akun as $a) {
            $n = self::nilai($a, $saldo[$a->id] ?? 0);
            if ($n === 0) {
                continue;
            }
            $kel[$a->group ?: $a->type][] = ['akun' => $a, 'nilai' => $n];
        }
        $jumlah = fn (string $g) => array_sum(array_column($kel[$g] ?? [], 'nilai'));
        $pendapatan = $jumlah('Pendapatan usaha');
        $hpp = $jumlah('Harga pokok');
        $kotor = $pendapatan - $hpp;
        $operasional = $jumlah('Beban operasional');
        $usaha = $kotor - $operasional;
        $lainMasuk = $jumlah('Pendapatan lain');
        $lainKeluar = $jumlah('Beban lain');
        $bersih = $usaha + $lainMasuk - $lainKeluar;

        return compact('kel', 'pendapatan', 'hpp', 'kotor', 'operasional', 'usaha', 'lainMasuk', 'lainKeluar', 'bersih');
    }

    public static function neraca(string $tanggal): array
    {
        $saldo = self::saldoAkun(null, $tanggal);
        $awalTahun = CarbonImmutable::parse($tanggal)->startOfYear()->toDateString();
        $labaBerjalan = self::labaRugi(max($awalTahun, self::mulai()), $tanggal)['bersih'];
        $labaLalu = $awalTahun > self::mulai() ? self::labaRugi(self::mulai(), CarbonImmutable::parse($awalTahun)->subDay()->toDateString())['bersih'] : 0;
        $akun = Account::query()->whereIn('type', ['Aset', 'Kewajiban', 'Ekuitas'])->orderBy('sort')->orderBy('code')->get();
        $sisi = ['Aset' => [], 'Kewajiban' => [], 'Ekuitas' => []];
        foreach ($akun as $a) {
            $n = self::nilai($a, $saldo[$a->id] ?? 0);
            if ($n === 0 && ! $a->is_cash && $a->key !== 'persediaan') {
                continue;
            }
            $sisi[$a->type][$a->group ?: $a->type][] = ['akun' => $a, 'nilai' => $n];
        }
        if ($labaLalu) {
            $sisi['Ekuitas']['Laba'][] = ['akun' => null, 'nama' => 'Laba ditahan tahun-tahun lalu', 'nilai' => $labaLalu];
        }
        $sisi['Ekuitas']['Laba'][] = ['akun' => null, 'nama' => 'Laba (rugi) tahun berjalan', 'nilai' => $labaBerjalan];
        $total = fn (string $s) => array_sum(array_map(fn ($g) => array_sum(array_column($g, 'nilai')), $sisi[$s]));

        return ['sisi' => $sisi, 'aset' => $total('Aset'), 'kewajiban' => $total('Kewajiban'), 'ekuitas' => $total('Ekuitas'),
            'persediaan_buku' => self::nilai(Account::query()->find(self::akun('persediaan')), $saldo[self::akun('persediaan')] ?? 0)];
    }

    /** Samakan saldo akun Persediaan dengan nilai stok di Gudang (selisih ke beban selisih persediaan). */
    public static function cocokkanPersediaan(string $tanggal): int
    {
        $buku = self::neraca($tanggal)['persediaan_buku'];
        $gudang = self::nilaiStokGudang();
        $selisih = $gudang - $buku;
        if ($selisih === 0) {
            return 0;
        }
        $p = self::akun('persediaan');
        $s = self::akun('selisih_persediaan');
        self::posting('cocok:'.now()->format('YmdHis'), $tanggal, 'Manual', 'Penyesuaian persediaan ke nilai stok gudang',
            $selisih > 0 ? [[$p, $selisih, 0], [$s, 0, $selisih]] : [[$s, -$selisih, 0], [$p, 0, -$selisih]]);

        return $selisih;
    }

    public static function saldoKas(): array
    {
        $saldo = self::saldoAkun(null, today()->toDateString());

        return Account::query()->kas()->get()->map(fn ($a) => ['akun' => $a, 'saldo' => $saldo[$a->id] ?? 0])->all();
    }

    public static function rp(int|float $n): string
    {
        return ($n < 0 ? '−' : '').'Rp '.number_format(abs($n), 0, ',', '.');
    }
}
