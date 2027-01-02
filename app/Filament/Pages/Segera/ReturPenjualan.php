<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class ReturPenjualan extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?string $navigationLabel = 'Retur penjualan';

    protected static ?string $title = 'Retur penjualan';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'segera/retur-penjualan';

    protected static string $izinLihat = 'pesanan.lihat';

    protected static string $guna = 'Catat barang yang dikembalikan pembeli, pengembalian dana atau barang pengganti, dan stok yang kembali ke gudang.';

    protected static array $rencana = [
        'Retur dari pesanan yang sudah selesai',
        'Alasan retur dan foto kondisi barang',
        'Pilihan: kembalikan dana, tukar barang, atau potong tagihan',
        'Stok layak jual kembali ke gudang, yang rusak dicatat sebagai kerusakan',
        'Jurnal keuangan otomatis',
    ];
}
