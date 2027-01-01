<?php

namespace App\Support;

use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Promo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ongkir otomatis lewat RajaOngkir API V2 (Komerce).
 * - Tujuan dicari dengan teks (kecamatan, kelurahan, kota, atau kode pos) → id tujuan.
 * - Tarif dihitung dari gudang asal (Pengaturan Situs) ke id tujuan, berat dalam gram.
 * Semua hasil di-cache agar hemat kuota API. Bila API gagal, checkout tetap jalan dan ongkir dikonfirmasi admin.
 */
class Ongkir
{
    public const KURIR = [
        'jne' => 'JNE', 'pos' => 'POS Indonesia', 'tiki' => 'TIKI', 'sicepat' => 'SiCepat', 'jnt' => 'J&T Express',
        'anteraja' => 'AnterAja', 'ide' => 'ID Express', 'sap' => 'SAP Express', 'ninja' => 'Ninja Xpress',
        'lion' => 'Lion Parcel', 'wahana' => 'Wahana', 'ncs' => 'NCS', 'rex' => 'REX', 'sentral' => 'Sentral Cargo',
    ];

    private static ?array $kunciMemo = null;

    /**
     * Kunci API RajaOngkir. Utama: disimpan Superadmin di Pengaturan situs (tabel settings, kunci "integrasi", terenkripsi dengan APP_KEY).
     * Cadangan: RAJAONGKIR_KEY di .env.
     */
    public static function kunci(): ?string
    {
        return self::sumberKunci()[0];
    }

    /** @return array{0:?string,1:?string} [kunci, sumber: 'pengaturan'|'env'|null] */
    public static function sumberKunci(): array
    {
        if (self::$kunciMemo !== null) {
            return self::$kunciMemo;
        }
        $tersandi = Cache::remember('ongkir:kunci', 300, fn () => (string) (((array) Setting::ambil('integrasi', []))['rajaongkir_key'] ?? ''));
        if ($tersandi !== '') {
            try {
                $k = trim(Crypt::decryptString($tersandi));
                if ($k !== '') {
                    return self::$kunciMemo = [$k, 'pengaturan'];
                }
            } catch (Throwable $e) {
                Log::warning('Kunci RajaOngkir di pengaturan tidak bisa dibuka (APP_KEY berubah?). Isi ulang di Pengaturan situs.');
            }
        }
        $env = trim((string) config('services.rajaongkir.key'));

        return self::$kunciMemo = $env !== '' ? [$env, 'env'] : [null, null];
    }

    /** Simpan (atau hapus bila kosong) kunci di pengaturan. Hanya dipanggil dari halaman Superadmin. */
    public static function simpanKunci(?string $kunci): void
    {
        $data = (array) Setting::ambil('integrasi', []);
        $kunci = trim((string) $kunci);
        if ($kunci === '') {
            unset($data['rajaongkir_key']);
        } else {
            $data['rajaongkir_key'] = Crypt::encryptString($kunci);
        }
        Setting::simpan('integrasi', $data);
        Cache::forget('ongkir:kunci');
        self::$kunciMemo = null;
    }

    /** Empat karakter terakhir untuk ditampilkan, mis. "••••ab12". */
    public static function kunciSamar(): ?string
    {
        $k = self::kunci();

        return $k ? '••••'.mb_substr($k, -4) : null;
    }

    /** Siap dipakai di checkout: kunci API ada, fitur dinyalakan, gudang asal dipilih, minimal satu kurir. */
    public static function aktif(): bool
    {
        return self::kunci() && Situs::cfg('ongkir_aktif') && Situs::cfg('ongkir_asal_id') && self::kurir();
    }

    /** @return list<string> */
    public static function kurir(): array
    {
        return array_values(array_intersect((array) Situs::cfg('ongkir_kurir', ['jne', 'pos', 'sicepat', 'jnt']), array_keys(self::KURIR)));
    }

    private static function http()
    {
        return Http::baseUrl(rtrim((string) config('services.rajaongkir.url'), '/'))
            ->withHeaders(['key' => (string) self::kunci(), 'Accept' => 'application/json'])
            ->timeout(12)->connectTimeout(6);
    }

    /**
     * Cari tujuan. @return list<array{id:int,label:string,kota:?string,kecamatan:?string,kodepos:?string}>|null  null = API gagal
     */
    public static function cariTujuan(string $q): ?array
    {
        $q = trim(preg_replace('/\s+/', ' ', $q));
        if (mb_strlen($q) < 3 || ! self::kunci()) {
            return [];
        }
        $kunciCache = 'ongkir:tujuan:'.md5(mb_strtolower($q));
        if (($ada = Cache::get($kunciCache)) !== null) {
            return $ada;
        }
        try {
            $r = self::http()->get('destination/domestic-destination', ['search' => $q, 'limit' => 15, 'offset' => 0]);
            if ($r->status() === 404) {
                Cache::put($kunciCache, [], now()->addDay());

                return [];
            }
            if (! $r->successful()) {
                Log::warning('RajaOngkir cari tujuan gagal', ['status' => $r->status(), 'body' => mb_substr($r->body(), 0, 300)]);

                return null;
            }
            $hasil = collect($r->json('data') ?? [])->map(fn ($d) => [
                'id' => (int) ($d['id'] ?? 0),
                'label' => (string) ($d['label'] ?? implode(', ', array_filter([$d['subdistrict_name'] ?? null, $d['district_name'] ?? null, $d['city_name'] ?? null, $d['province_name'] ?? null, $d['zip_code'] ?? null]))),
                'kota' => $d['city_name'] ?? null,
                'kecamatan' => $d['district_name'] ?? null,
                'kodepos' => isset($d['zip_code']) && $d['zip_code'] !== '0' ? (string) $d['zip_code'] : null,
            ])->filter(fn ($d) => $d['id'] > 0)->values()->all();
            Cache::put($kunciCache, $hasil, now()->addDays(7));

            return $hasil;
        } catch (Throwable $e) {
            Log::warning('RajaOngkir cari tujuan error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Tarif semua kurir aktif. @return list<array{kode:string,nama:string,layanan:string,deskripsi:string,biaya:int,etd:string}>|null  null = API gagal
     */
    public static function tarif(int $tujuan, int $gram): ?array
    {
        $asal = (int) Situs::cfg('ongkir_asal_id');
        $kurir = self::kurir();
        if (! self::kunci() || ! $asal || $tujuan <= 0 || ! $kurir) {
            return null;
        }
        $gram = max(1, $gram);
        $kunciCache = 'ongkir:tarif:'.md5(implode('|', [$asal, $tujuan, $gram, implode(':', $kurir)]));
        if (($ada = Cache::get($kunciCache)) !== null) {
            return $ada;
        }
        try {
            $r = self::http()->asForm()->post('calculate/domestic-cost', [
                'origin' => $asal, 'destination' => $tujuan, 'weight' => $gram, 'courier' => implode(':', $kurir), 'price' => 'lowest',
            ]);
            if (! $r->successful()) {
                Log::warning('RajaOngkir tarif gagal', ['status' => $r->status(), 'body' => mb_substr($r->body(), 0, 300)]);

                return null;
            }
            $hasil = collect($r->json('data') ?? [])->map(fn ($d) => [
                'kode' => strtolower((string) ($d['code'] ?? '')),
                'nama' => self::KURIR[strtolower((string) ($d['code'] ?? ''))] ?? (string) ($d['name'] ?? strtoupper((string) ($d['code'] ?? ''))),
                'layanan' => (string) ($d['service'] ?? ''),
                'deskripsi' => (string) ($d['description'] ?? ''),
                'biaya' => (int) ($d['cost'] ?? 0),
                'etd' => trim(str_ireplace(['day', 'days', 'hari'], '', (string) ($d['etd'] ?? ''))),
            ])->filter(fn ($d) => $d['biaya'] > 0 && $d['kode'] !== '' && $d['layanan'] !== '')
                ->sortBy('biaya')->values()->all();
            Cache::put($kunciCache, $hasil, now()->addHours(6));

            return $hasil;
        } catch (Throwable $e) {
            Log::warning('RajaOngkir tarif error: '.$e->getMessage());

            return null;
        }
    }

    /** Cari satu layanan di hasil tarif (untuk memverifikasi pilihan pelanggan di server). */
    public static function layanan(int $tujuan, int $gram, string $kode, string $layanan): ?array
    {
        return collect(self::tarif($tujuan, $gram) ?? [])->first(fn ($d) => $d['kode'] === strtolower($kode) && $d['layanan'] === $layanan);
    }

    /** Berat kiriman dalam gram dari isi keranjang [['v'|'p' => id, 'q' => jumlah]]. Varian tanpa berat memakai berat bawaan. */
    public static function beratKeranjang(array $baris): int
    {
        $bawaan = max(1, (int) Situs::cfg('ongkir_berat_bawaan', 1000));
        $perVarian = [];
        $paket = [];
        foreach (array_slice($baris, 0, Keranjang::MAKS_BARIS) as $b) {
            $q = max(0, min(Keranjang::MAKS_JUMLAH, (int) ($b['q'] ?? 0)));
            if (! empty($b['p'])) {
                $paket[(int) $b['p']] = ($paket[(int) $b['p']] ?? 0) + $q;
            } elseif (! empty($b['v'])) {
                $perVarian[(int) $b['v']] = ($perVarian[(int) $b['v']] ?? 0) + $q;
            }
        }
        foreach (Promo::query()->whereIn('id', array_keys($paket))->with('items')->get() as $p) {
            foreach ($p->items as $pi) {
                $perVarian[$pi->product_variant_id] = ($perVarian[$pi->product_variant_id] ?? 0) + $pi->qty * $paket[$p->id];
            }
        }
        $berat = ProductVariant::query()->whereIn('id', array_keys($perVarian))->pluck('weight_gram', 'id');
        $total = 0;
        foreach ($perVarian as $id => $q) {
            $total += ((int) ($berat[$id] ?? 0) ?: $bawaan) * $q;
        }

        return max(1, (int) $total);
    }

    /** Uji koneksi untuk tombol di Pengaturan Situs: menampilkan alasan gagal yang jelas. */
    public static function uji(): array
    {
        $kunci = self::kunci();
        if (! $kunci) {
            return [false, 'Kunci API belum diisi. Superadmin bisa mengisinya di bagian "Kunci API RajaOngkir" halaman ini.'];
        }
        if ($kunci !== trim($kunci, " \t\"'")) {
            return [false, 'Kunci mengandung tanda kutip di awal/akhir. Isi ulang kuncinya tanpa tanda kutip.'];
        }
        try {
            $r = self::http()->get('destination/domestic-destination', ['search' => 'ciamis', 'limit' => 1, 'offset' => 0]);
        } catch (Throwable $e) {
            $m = $e->getMessage();
            $saran = str_contains($m, 'SSL') || str_contains($m, 'certificate') || str_contains($m, 'cURL error 60')
                ? 'Masalah sertifikat SSL di server/komputer (cURL error 60).'
                : 'Server tidak bisa menghubungi rajaongkir.komerce.id (cek internet, firewall, atau DNS).';

            return [false, $saran.' Detail: '.mb_substr($m, 0, 200)];
        }
        $pesan = (string) ($r->json('meta.message') ?? mb_substr(strip_tags($r->body()), 0, 150));
        if ($r->successful()) {
            $label = $r->json('data.0.label') ?? 'tidak ada data';

            return [true, 'Terhubung. Contoh hasil: '.$label];
        }

        return [false, match (true) {
            in_array($r->status(), [400, 401], true) && stripos($pesan, 'key') !== false => 'Kunci ditolak ('.$r->status().': '.$pesan.'). Pastikan yang disalin adalah APIKEY "Shipping Cost", bukan "Shipping Delivery", dan sudah aktif. Kunci RajaOngkir lama (sebelum pindah ke Komerce) tidak berlaku.',
            $r->status() === 403 => 'Akses ditolak (403: '.$pesan.'). Biasanya paket/kuota belum aktif atau habis. Cek di dashboard Komerce Collaborator.',
            $r->status() === 429 => 'Terlalu banyak permintaan atau kuota harian habis (429: '.$pesan.').',
            default => 'RajaOngkir menjawab '.$r->status().': '.$pesan,
        }];
    }
}
