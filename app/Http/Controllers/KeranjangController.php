<?php

namespace App\Http\Controllers;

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
        return view('situs.checkout', ['aktif' => null, 'noindex' => true, 'minimal' => Keranjang::minimalBelanja()]);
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
            'kota' => ['required', 'string', 'max:100'],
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
