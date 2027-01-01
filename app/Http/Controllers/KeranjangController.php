<?php

namespace App\Http\Controllers;

use App\Support\Ongkir;
use Illuminate\Support\Str;

use App\Models\Order;
use App\Support\Keranjang;
use App\Support\Situs;
use Illuminate\Http\Request;

/** Keranjang, checkout, dan status pesanan untuk pengunjung situs. */
class KeranjangController extends Controller
{
    public function keranjang()
    {
        return view('situs.keranjang', ['aktif' => null, 'noindex' => true, 'minimal' => Keranjang::minimalBelanja()]);
    }

    /** Data terkini varian di keranjang (harga selalu dari database). */
    public function data(Request $request)
    {
        $ids = array_filter(explode(',', (string) $request->query('v', '')));
        $promo = array_filter(explode(',', (string) $request->query('p', '')));

        return response()->json(['varian' => Keranjang::dataVarian($ids), 'promo' => Keranjang::dataPromo($promo), 'minimal' => Keranjang::minimalBelanja()])
            ->header('Cache-Control', 'no-store');
    }

    public function checkout()
    {
        return view('situs.checkout', ['aktif' => null, 'noindex' => true, 'minimal' => Keranjang::minimalBelanja(), 'ongkir' => Ongkir::aktif()]);
    }

    /** Cari kecamatan/kelurahan/kode pos tujuan (RajaOngkir). */
    public function ongkirTujuan(Request $request)
    {
        abort_unless(Ongkir::aktif(), 404);
        $hasil = Ongkir::cariTujuan((string) $request->query('q', ''));

        return response()->json(['ok' => $hasil !== null, 'data' => $hasil ?? []]);
    }

    /** Pilihan kurir dan ongkir untuk isi keranjang ke tujuan tertentu. */
    public function ongkirTarif(Request $request)
    {
        abort_unless(Ongkir::aktif(), 404);
        $data = $request->validate(['tujuan' => ['required', 'integer', 'min:1'], 'isi' => ['required', 'string', 'max:5000']]);
        $baris = json_decode($data['isi'], true);
        if (! is_array($baris)) {
            return response()->json(['ok' => false, 'data' => []], 422);
        }
        $gram = Ongkir::beratKeranjang($baris);
        $tarif = Ongkir::tarif((int) $data['tujuan'], $gram);

        return response()->json(['ok' => $tarif !== null, 'berat' => $gram, 'data' => $tarif ?? []]);
    }

    public function simpan(Request $request)
    {
        // Jebakan bot: kolom ini tersembunyi dari manusia
        if (filled($request->input('situs_web'))) {
            return redirect()->route('beranda');
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'hp' => ['required', 'string', 'max:20', function ($attr, $v, $fail) {
                if (! Keranjang::normalisasiHp((string) $v)) {
                    $fail('Nomor WhatsApp belum benar. Contoh: 0812 3456 7890.');
                }
            }],
            'alamat' => ['required', 'string', 'max:500'],
            'kota' => [Ongkir::aktif() && $request->filled('tujuan_id') ? 'nullable' : 'required', 'string', 'max:100'],
            'tujuan_id' => ['nullable', 'integer', 'min:1'],
            'tujuan_label' => ['nullable', 'string', 'max:255'],
            'kurir' => ['nullable', 'string', 'max:80'],
            'kodepos' => ['nullable', 'string', 'max:10'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'setuju' => ['accepted'],
            'isi' => ['required', 'string', 'max:5000'],
        ], [
            'nama.required' => 'Nama penerima wajib diisi.',
            'hp.required' => 'Nomor WhatsApp wajib diisi.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'kota.required' => 'Kota atau kabupaten wajib diisi.',
            'setuju.accepted' => 'Centang persetujuan Kebijakan Privasi untuk melanjutkan.',
            'isi.required' => 'Keranjang masih kosong.',
        ]);

        $baris = json_decode($data['isi'], true);
        if (! is_array($baris)) {
            return back()->withInput()->withErrors(['isi' => 'Isi keranjang tidak terbaca. Muat ulang halaman lalu coba lagi.']);
        }

        // Ongkir otomatis: pilihan pelanggan diverifikasi ulang ke RajaOngkir (harga tidak pernah diambil dari browser)
        $data['ongkir'] = null;
        if (Ongkir::aktif() && ! empty($data['tujuan_id'])) {
            if (empty($data['kurir'])) {
                return back()->withInput()->withErrors(['kurir' => 'Pilih kurir pengiriman dulu.']);
            }
            [$kode, $layanan] = array_pad(explode('|', (string) $data['kurir'], 2), 2, '');
            $gram = Ongkir::beratKeranjang($baris);
            $pilihan = Ongkir::layanan((int) $data['tujuan_id'], $gram, $kode, $layanan);
            if ($pilihan) {
                $data['ongkir'] = $pilihan + ['tujuan_id' => (int) $data['tujuan_id'], 'tujuan_label' => $data['tujuan_label'] ?? null, 'berat' => $gram];
                if (blank($data['kota'] ?? null)) {
                    $tujuan = collect(Ongkir::cariTujuan((string) ($data['tujuan_label'] ?? '')) ?? [])->firstWhere('id', (int) $data['tujuan_id']);
                    $data['kota'] = $tujuan['kota'] ?? Str::limit((string) ($data['tujuan_label'] ?? '-'), 100, '');
                    $data['kodepos'] = $data['kodepos'] ?: ($tujuan['kodepos'] ?? null);
                }
            } elseif (blank($data['kota'] ?? null)) {
                $data['kota'] = Str::limit((string) ($data['tujuan_label'] ?? '-'), 100, '');
            }
        }

        [$order, $galat] = Keranjang::buatPesananAman($baris, $data);
        if (! $order) {
            return back()->withInput()->withErrors(['isi' => $galat]);
        }

        return redirect()->to($order->urlStatus())->with('baru', true);
    }

    public function lihat(Request $request, string $nomor)
    {
        $order = Order::query()->where('number', $nomor)->with('items.variant.product:id,slug,image')->first();
        abort_unless($order && $order->access_token && hash_equals($order->access_token, (string) $request->query('t')), 404);

        return view('situs.pesanan', [
            'order' => $order,
            'baru' => (bool) session('baru'),
            'waPelanggan' => Situs::wa(Keranjang::pesanPelanggan($order)),
            'aktif' => null,
            'noindex' => true,
        ]);
    }

    public function cek()
    {
        return view('situs.cek-pesanan', ['aktif' => null, 'noindex' => true]);
    }

    public function cari(Request $request)
    {
        $data = $request->validate(['nomor' => ['required', 'string', 'max:30'], 'hp' => ['required', 'string', 'max:20']]);
        $hp = Keranjang::normalisasiHp($data['hp']);
        $order = $hp ? Order::query()->where('number', strtoupper(trim($data['nomor'])))->where('recipient_phone', $hp)->first() : null;

        if (! $order || ! $order->access_token) {
            return back()->withInput()->withErrors(['nomor' => 'Pesanan tidak ditemukan. Periksa nomor pesanan dan nomor WhatsApp yang dipakai saat memesan.']);
        }

        return redirect()->to($order->urlStatus());
    }
}
