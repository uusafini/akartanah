<?php

namespace App\Support;

/**
 * Daftar izin dan peran bawaan, mengikuti RBAC di prototipe.
 * Superadmin selalu boleh semua (lihat AppServiceProvider: Gate::before).
 */
class Izin
{
    public const MODUL = [
        'ringkasan' => ['lihat'],
        'pesanan' => ['lihat', 'ubah'],
        'pelanggan' => ['lihat', 'ubah'],
        'produk' => ['lihat', 'ubah', 'harga'],
        'stok' => ['lihat', 'ubah'],
        'batch' => ['lihat', 'ubah'],
        'artikel' => ['lihat', 'tulis', 'terbit'],
        'kabar' => ['lihat', 'tulis', 'terbit'],
        'website' => ['lihat', 'ubah'],
        'promo' => ['lihat', 'ubah'],
        'pembelian' => ['lihat', 'ubah'],
        'produksi' => ['lihat', 'ubah'],
        'pembibitan' => ['lihat', 'ubah'],
        'keuangan' => ['lihat', 'ubah'],
        'sdm' => ['lihat', 'ubah', 'gaji'],
        'log' => ['lihat'],
        'chat' => ['lihat', 'ubah'],
        'pengguna' => ['lihat', 'ubah'],
        'pengaturan' => ['lihat', 'ubah'],
    ];

    public const PERAN = [
        'Superadmin' => '*',
        'Owner' => ['ringkasan.lihat', 'promo.lihat', 'pembelian.lihat', 'produksi.lihat', 'pembibitan.lihat', 'pesanan.lihat', 'pelanggan.lihat', 'produk.lihat', 'produk.harga', 'stok.lihat', 'batch.lihat', 'artikel.lihat', 'kabar.lihat', 'website.lihat', 'chat.lihat', 'pengaturan.lihat', 'keuangan.lihat', 'keuangan.ubah', 'log.lihat', 'sdm.lihat', 'sdm.ubah', 'sdm.gaji'],
        'Admin' => ['pembelian.lihat', 'pembelian.ubah', 'produksi.lihat', 'pembibitan.lihat', 'pembibitan.ubah', 'pesanan.lihat', 'pesanan.ubah', 'pelanggan.lihat', 'pelanggan.ubah', 'produk.lihat', 'produk.ubah', 'stok.lihat', 'stok.ubah', 'batch.lihat', 'batch.ubah', 'artikel.lihat', 'artikel.tulis', 'artikel.terbit', 'kabar.lihat', 'kabar.tulis', 'kabar.terbit', 'chat.lihat', 'sdm.lihat'],
        'Admin Online' => ['pesanan.lihat', 'pesanan.ubah', 'pelanggan.lihat', 'pelanggan.ubah', 'produk.lihat', 'stok.lihat', 'chat.lihat', 'chat.ubah', 'kabar.lihat'],
        'Tim Konten' => ['produk.lihat', 'artikel.lihat', 'artikel.tulis', 'kabar.lihat', 'kabar.tulis'],
        'Staf' => ['produksi.lihat', 'produksi.ubah', 'pembibitan.lihat', 'pembibitan.ubah', 'pesanan.lihat', 'stok.lihat', 'stok.ubah', 'batch.lihat', 'batch.ubah'],
    ];

    /** @return list<string> */
    public static function semua(): array
    {
        $out = [];
        foreach (self::MODUL as $modul => $aksi) {
            foreach ($aksi as $a) {
                $out[] = "$modul.$a";
            }
        }

        return $out;
    }
}
