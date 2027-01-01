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
