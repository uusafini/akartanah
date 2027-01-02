<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class PenawaranHarga extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Penawaran harga';

    protected static ?string $title = 'Penawaran harga';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'segera/penawaran-harga';

    protected static string $izinLihat = 'pesanan.lihat';

    protected static string $guna = 'Buat dan kirim penawaran harga untuk reseller, proyek, dan pembeli ekspor, lalu ubah menjadi pesanan bila disetujui.';

    protected static array $rencana = [
        'Penawaran bernomor dengan masa berlaku',
        'Harga khusus per pelanggan atau per jumlah',
        'Kirim sebagai PDF atau tautan WhatsApp',
        'Ubah penawaran yang disetujui menjadi pesanan sekali klik',
        'Status: draf, terkirim, disetujui, ditolak, kedaluwarsa',
    ];
}
