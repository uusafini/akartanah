<?php

namespace App\Filament\Support;

/** Warna badge status yang sama di seluruh dashboard. */
class Warna
{
    public static function status(?string $state): string
    {
        return match ($state) {
            'Terbit', 'Aktif', 'Tampil', 'Lolos', 'Selesai', 'Dibayar', 'Lunas', 'Diterima' => 'success',
            'Perlu ditinjau', 'Uji pasar', 'Menunggu uji', 'Menunggu bayar', 'Menunggu konfirmasi', 'Dikemas', 'Sebagian', 'Belum lunas', 'Berjalan', 'Rencana' => 'warning',
            'Dikirim' => 'info',
            'Dibatalkan', 'Ditahan', 'Batal', 'Gagal' => 'danger',
            default => 'gray',
        };
    }
}
