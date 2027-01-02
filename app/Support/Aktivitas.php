<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pencatat log aktivitas. Model yang dipantau didaftarkan di daftar() dan dicatat lewat event Eloquent.
 * Baris turunan otomatis (baris jurnal, mutasi stok, level stok, baris nota) sengaja tidak dicatat: induknya sudah tercatat.
 */
class Aktivitas
{
    private static ?string $batch = null;

    public static bool $diam = false;

    /** Model yang dipantau => nama modul. */
    public static function daftar(): array
    {
        $M = 'App\\Models\\';

        return [
            $M.'Order' => 'Pesanan', $M.'Customer' => 'Pelanggan',
            $M.'Product' => 'Produk', $M.'ProductVariant' => 'Varian produk', $M.'Category' => 'Kategori',
            $M.'Promo' => 'Promo', $M.'Popup' => 'Popup promo',
            $M.'Supplier' => 'Pemasok', $M.'Purchase' => 'Pembelian', $M.'PurchasePayment' => 'Pembayaran pembelian',
            $M.'Item' => 'Barang', $M.'Warehouse' => 'Lokasi', $M.'StockCount' => 'Opname',
            $M.'Employee' => 'SDM', $M.'Position' => 'SDM', $M.'Branch' => 'SDM', $M.'Division' => 'SDM', $M.'Skill' => 'SDM', $M.'EmployeeSkill' => 'SDM', $M.'WageStandard' => 'SDM', $M.'WageStandardRow' => 'SDM',
            $M.'Recipe' => 'Resep', $M.'Production' => 'Produksi', $M.'Batch' => 'Batch & Kartu Mutu',
            $M.'PlantProtocol' => 'Protokol tanaman', $M.'NurseryBatch' => 'Pembibitan',
            $M.'CashTransaction' => 'Uang masuk & keluar', $M.'FixedAsset' => 'Aset tetap', $M.'Account' => 'Daftar akun', $M.'Journal' => 'Jurnal',
            $M.'Article' => 'Artikel', $M.'News' => 'Kabar', $M.'Page' => 'Halaman', $M.'Project' => 'Hasil kerja', $M.'Testimonial' => 'Testimoni',
            $M.'Persona' => 'Chat & AI', $M.'KbItem' => 'Chat & AI', $M.'KbCategory' => 'Chat & AI', $M.'QuickReply' => 'Chat & AI',
            $M.'SocialAccount' => 'Medsos', $M.'User' => 'Pengguna', $M.'Setting' => 'Pengaturan',
        ];
    }

    /** Kolom yang tidak dicatat. */
    private const ABAIKAN = ['created_at', 'updated_at', 'remember_token', 'last_login_at', 'preferences', 'email_verified_at', 'search_text', 'views', 'view_count'];

    /** Nama kolom yang mudah dibaca. */
    private const LABEL = [
        'name' => 'Nama', 'title' => 'Judul', 'code' => 'Kode', 'sku' => 'SKU', 'slug' => 'Alamat (slug)', 'price' => 'Harga', 'compare_price' => 'Harga coret',
        'status' => 'Status', 'is_active' => 'Aktif', 'description' => 'Deskripsi', 'short_description' => 'Deskripsi singkat', 'stock' => 'Stok',
        'qty' => 'Jumlah', 'unit' => 'Satuan', 'total' => 'Total', 'subtotal' => 'Subtotal', 'shipping' => 'Ongkir', 'tax' => 'Pajak', 'discount' => 'Diskon',
        'amount' => 'Jumlah', 'paid' => 'Dibayar', 'paid_at' => 'Waktu bayar', 'email' => 'Email', 'phone' => 'Telepon', 'address' => 'Alamat',
        'avg_cost' => 'HPP rata-rata', 'cost' => 'Harga perolehan', 'type' => 'Jenis', 'category' => 'Kategori', 'notes' => 'Catatan', 'note' => 'Catatan',
        'date' => 'Tanggal', 'weight_gram' => 'Berat (gram)', 'image' => 'Gambar', 'gallery' => 'Galeri', 'specs' => 'Spesifikasi', 'content' => 'Isi',
        'published_at' => 'Terbit', 'starts_at' => 'Mulai', 'ends_at' => 'Selesai', 'sort' => 'Urutan', 'value' => 'Nilai', 'password' => 'Kata sandi',
        'supplier_id' => 'Pemasok', 'warehouse_id' => 'Lokasi', 'item_id' => 'Barang', 'product_id' => 'Produk', 'category_id' => 'Kategori',
        'customer_id' => 'Pelanggan', 'user_id' => 'Pengguna', 'payment_method' => 'Cara bayar', 'channel' => 'Kanal', 'procurement' => 'Pengadaan',
        'output_qty' => 'Hasil', 'stage' => 'Tahap', 'sown_qty' => 'Jumlah tanam', 'is_cancelled' => 'Dibatalkan', 'receive_status' => 'Status terima',
        'pay_status' => 'Status bayar', 'due_on' => 'Jatuh tempo', 'purchased_on' => 'Tanggal nota', 'method' => 'Cara bayar', 'cash_account_id' => 'Kas',
        'category_account_id' => 'Kategori', 'to_account_id' => 'Kas tujuan', 'party' => 'Pihak', 'life_months' => 'Umur (bulan)', 'residual' => 'Nilai sisa',
        'disposed_on' => 'Dilepas', 'username' => 'Username', 'url' => 'Tautan', 'platform' => 'Platform', 'consent' => 'Izin tampil', 'rating' => 'Rating',
    ];

    public static function batch(): string
    {
        return self::$batch ??= (string) Str::uuid();
    }

    public static function aktif(): bool
    {
        if (self::$diam) {
            return false;
        }
        // Migrasi, seeder, dan perintah konsol tidak dicatat (kecuali tugas terjadwal yang sengaja memanggil aksi()).
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return false;
        }

        return Cache::rememberForever('log:aktif', fn () => Schema::hasTable('activity_logs'));
    }

    public static function daftarkan(): void
    {
        foreach (array_keys(self::daftar()) as $kelas) {
            if (! class_exists($kelas)) {
                continue;
            }
            $kelas::created(fn (Model $m) => self::dariModel('buat', $m));
            $kelas::updated(fn (Model $m) => self::dariModel('ubah', $m));
            $kelas::deleted(fn (Model $m) => self::dariModel('hapus', $m));
        }
    }

    public static function dariModel(string $event, Model $m): void
    {
        if (! self::aktif()) {
            return;
        }
        // Jurnal otomatis sudah tercatat lewat sumbernya; yang dicatat hanya jurnal manual & saldo awal.
        if ($m instanceof \App\Models\Journal && ! in_array($m->kind, ['Manual', 'Saldo awal'], true)) {
            return;
        }
        $perubahan = [];
        if ($event === 'ubah') {
            foreach ($m->getChanges() as $k => $baru) {
                if (in_array($k, self::ABAIKAN, true)) {
                    continue;
                }
                $lama = $m->getOriginal($k);
                if ($m instanceof \App\Models\Setting && $k === 'value') {
                    $perubahan += self::bedaPengaturan((array) (is_array($lama) ? $lama : json_decode((string) $lama, true)), (array) (is_array($baru) ? $baru : json_decode((string) $baru, true)), (string) $m->key);

                    continue;
                }
                $perubahan[$k] = [self::nilai($k, $lama), self::nilai($k, $baru)];
            }
            if (! $perubahan) {
                return;
            }
        } else {
            foreach (array_slice($m->getAttributes(), 0, 40, true) as $k => $v) {
                if (in_array($k, self::ABAIKAN, true) || $k === 'id' || $v === null || $v === '') {
                    continue;
                }
                $perubahan[$k] = $event === 'buat' ? [null, self::nilai($k, $v)] : [self::nilai($k, $v), null];
            }
            if ($m instanceof \App\Models\Setting) {
                $perubahan = ['value' => [$event === 'buat' ? null : '(pengaturan)', $event === 'buat' ? '(pengaturan baru)' : null]];
            }
        }
        self::tulis($event, self::daftar()[get_class($m)] ?? class_basename($m), $m, null, $perubahan);
    }

    /** Catat aksi penting (tutup buku, terima barang, panen, dll.). */
    public static function aksi(string $modul, string $uraian, ?Model $subjek = null, array $rincian = []): void
    {
        if (self::$diam || ! Cache::rememberForever('log:aktif', fn () => Schema::hasTable('activity_logs'))) {
            return;
        }
        $perubahan = [];
        foreach ($rincian as $k => $v) {
            $perubahan[$k] = [null, is_scalar($v) || $v === null ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)];
        }
        self::tulis('aksi', $modul, $subjek, $uraian, $perubahan);
    }

    public static function login(string $event, ?\App\Models\User $u, ?string $email = null): void
    {
        if (! Cache::rememberForever('log:aktif', fn () => Schema::hasTable('activity_logs'))) {
            return;
        }
        self::tulis($event, 'Akun', $u, match ($event) { 'login' => 'Masuk ke dashboard', 'logout' => 'Keluar', default => 'Gagal masuk' },
            $email ? ['email' => [null, $email]] : [], $u);
    }

    private static function tulis(string $event, string $modul, ?Model $subjek, ?string $uraian, array $perubahan, ?\App\Models\User $pelaku = null): void
    {
        try {
            $u = $pelaku ?? auth()->user();
            $req = app()->bound('request') ? request() : null;
            ActivityLog::query()->create([
                'user_id' => $u?->id,
                'user_name' => $u?->name ?? ($event === 'login_gagal' ? null : 'Sistem'),
                'user_role' => $u && method_exists($u, 'getRoleNames') ? $u->getRoleNames()->first() : null,
                'event' => $event,
                'module' => mb_substr($modul, 0, 60),
                'subject_type' => $subjek?->getMorphClass(),
                'subject_id' => $subjek?->getKey(),
                'subject_label' => $subjek ? mb_substr(self::labelData($subjek), 0, 250) : null,
                'description' => $uraian ? mb_substr($uraian, 0, 250) : null,
                'changes' => $perubahan ?: null,
                'ip' => $req?->ip(),
                'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 250) : null,
                'batch' => self::batch(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Log aktivitas gagal ditulis: '.$e->getMessage());
        }
    }

    public static function labelData(Model $m): string
    {
        if ($m instanceof \App\Models\Setting) {
            return ['situs' => 'Pengaturan situs', 'keuangan' => 'Pengaturan keuangan', 'integrasi' => 'Integrasi (kunci API)'][$m->key] ?? 'Pengaturan: '.$m->key;
        }
        foreach (['number', 'code', 'name', 'title', 'description', 'question', 'email'] as $k) {
            if (filled($m->getAttribute($k))) {
                $v = (string) $m->getAttribute($k);
                if ($k === 'code' && filled($m->getAttribute('name'))) {
                    return $m->getAttribute('name').' ('.$v.')';
                }

                return $v;
            }
        }

        return class_basename($m).' #'.$m->getKey();
    }

    public static function labelKolom(string $k): string
    {
        return self::LABEL[$k] ?? Str::of($k)->replace(['_id', '_'], ['', ' '])->ucfirst()->toString();
    }

    /** Nilai untuk disimpan: rahasia disamarkan, teks panjang dipotong. */
    public static function nilai(string $k, mixed $v): mixed
    {
        if ($v === null) {
            return null;
        }
        if (self::rahasia($k)) {
            return self::samar((string) (is_array($v) ? json_encode($v) : $v));
        }
        if (is_bool($v)) {
            return $v ? 'Ya' : 'Tidak';
        }
        if (is_array($v) || is_object($v)) {
            $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $v = (string) $v;
        if (str_starts_with($v, 'eyJpdiI6')) { // nilai terenkripsi Laravel
            return '(terenkripsi)';
        }

        return mb_strlen($v) > 300 ? mb_substr(strip_tags($v), 0, 297).'…' : $v;
    }

    private static function rahasia(string $k): bool
    {
        return (bool) preg_match('/password|token|secret|api_?key|_key$|^key$|kunci|bank_number|bank_account|nomor_rekening|^nik$|npwp|pin/i', $k);
    }

    private static function samar(string $v): string
    {
        return $v === '' ? '' : '••••'.(mb_strlen($v) > 8 ? mb_substr($v, -4) : '');
    }

    /** Perbedaan isi pengaturan (array bertingkat), per kunci. */
    private static function bedaPengaturan(array $lama, array $baru, string $grup): array
    {
        $out = [];
        $rata = function (array $a, string $awal = '') use (&$rata): array {
            $r = [];
            foreach ($a as $k => $v) {
                $kunci = $awal === '' ? (string) $k : $awal.'.'.$k;
                if (is_array($v) && $v !== [] && array_keys($v) !== range(0, count($v) - 1)) {
                    $r += $rata($v, $kunci);
                } else {
                    $r[$kunci] = is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v;
                }
            }

            return $r;
        };
        $a = $rata($lama);
        $b = $rata($baru);
        foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $k) {
            if (($a[$k] ?? null) != ($b[$k] ?? null)) {
                $out[$k] = ($grup === 'integrasi' || self::rahasia($k))
                    ? [isset($a[$k]) ? self::samar((string) $a[$k]) : null, isset($b[$k]) ? self::samar((string) $b[$k]) : null]
                    : [self::nilai($k, $a[$k] ?? null), self::nilai($k, $b[$k] ?? null)];
            }
        }

        return array_slice($out, 0, 60, true);
    }

    /** "Chrome · macOS" dari user agent. */
    public static function perangkat(?string $ua): ?string
    {
        if (! $ua) {
            return null;
        }
        $b = match (true) {
            str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') => 'Opera', str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') => 'Firefox', str_contains($ua, 'Chrome/') => 'Chrome', str_contains($ua, 'Safari/') => 'Safari', default => 'Peramban lain',
        };
        $o = match (true) {
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS', str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Mac OS X') => 'macOS', str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Linux') => 'Linux', default => 'lainnya',
        };

        return $b.' · '.$o.(preg_match('/Mobile|Android|iPhone/', $ua) ? ' (HP)' : '');
    }

    /** Hapus catatan lebih dari 1 tahun; dipanggil paling sering sekali sehari. */
    public static function bersihkan(): void
    {
        if (Cache::add('log:bersih', 1, now()->addDay())) {
            ActivityLog::query()->where('created_at', '<', now()->subYear())->toBase()->delete();
        }
    }
}
