<?php

use App\Http\Controllers\SitusController;
use Illuminate\Support\Facades\Route;

// Situs publik. Dashboard tim ada di /admin (Filament).
Route::controller(SitusController::class)->group(function () {
    Route::get('/', 'beranda')->name('beranda');
    Route::get('/katalog', 'katalog')->name('katalog');
    Route::get('/produk/{slug}', 'produk')->name('produk');
    Route::get('/panduan', 'panduan')->name('panduan.index');
    Route::get('/panduan/{slug}', 'artikel')->name('panduan.show');
    Route::get('/kabar', 'kabar')->name('kabar.index');
    Route::get('/kabar/{slug}', 'kabarDetail')->name('kabar.show');
    Route::get('/halaman/{slug}', 'halaman')->name('halaman');
    Route::get('/batch/{kode?}', 'batch')->name('batch');
    Route::get('/cari', 'cari')->name('cari');
    Route::get('/profil', 'profil')->name('profil');
    Route::get('/layanan', 'layanan')->name('layanan');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/robots.txt', 'robots');
});

// Keranjang dan pesanan (Tahap 1: ongkir dan pembayaran dikonfirmasi admin)
Route::controller(\App\Http\Controllers\KeranjangController::class)->group(function () {
    Route::get('/keranjang', 'keranjang')->name('keranjang');
    Route::get('/keranjang/data', 'data')->middleware('throttle:60,1')->name('keranjang.data');
    Route::get('/checkout', 'checkout')->name('checkout');
    Route::post('/checkout', 'simpan')->middleware('throttle:10,1')->name('checkout.simpan');
    Route::get('/ongkir/tujuan', 'ongkirTujuan')->middleware('throttle:40,1')->name('ongkir.tujuan');
    Route::post('/ongkir/tarif', 'ongkirTarif')->middleware('throttle:30,1')->name('ongkir.tarif');
    Route::get('/pesanan', 'cek')->name('pesanan.cek');
    Route::post('/pesanan', 'cari')->middleware('throttle:10,1')->name('pesanan.cari');
    Route::get('/pesanan/{nomor}', 'lihat')->name('pesanan.lihat');
});

// Lembar kerja produksi siap cetak (untuk tim di area produksi)
Route::get('/admin/keuangan/bukti/{transaksi}', \App\Http\Controllers\BuktiKasController::class)->name('admin.keuangan.bukti');
Route::get('/admin/produksi/{production}/lembar-kerja', \App\Http\Controllers\LembarKerjaController::class)
    ->name('admin.produksi.lembar-kerja');
