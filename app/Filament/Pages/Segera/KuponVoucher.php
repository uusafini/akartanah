<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class KuponVoucher extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $navigationLabel = 'Kupon & voucher';

    protected static ?string $title = 'Kupon & voucher';

    protected static string|\UnitEnum|null $navigationGroup = 'Pemasaran';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'segera/kupon';

    protected static string $izinLihat = 'promo.lihat';

    protected static string $guna = 'Buat kode kupon potongan harga untuk kampanye, pelanggan baru, atau pelanggan setia.';

    protected static array $rencana = [
        'Potongan nominal atau persen, dengan batas maksimal',
        'Minimal belanja dan produk/kategori tertentu',
        'Kuota pemakaian dan masa berlaku',
        'Satu kali per pelanggan',
        'Laporan pemakaian kupon',
    ];
}
