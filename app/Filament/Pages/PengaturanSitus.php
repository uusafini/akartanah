<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;

/** Identitas situs, kontak, rekening pembayaran, dan aturan belanja. Disimpan di tabel settings (kunci "situs"). */
class PengaturanSitus extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan situs';

    protected static ?string $title = 'Pengaturan situs';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('pengaturan.lihat');
    }

    public function mount(): void
    {
        $this->form->fill((array) Setting::ambil('situs', []));
    }

    public function form(Schema $schema): Schema
    {
        $bolehUbah = (bool) auth()->user()?->can('pengaturan.ubah');

        return $schema->disabled(! $bolehUbah)->components([
            Section::make('Identitas dan kontak')->columns(2)->schema([
                TextInput::make('nama')->label('Nama toko')->required(),
                TextInput::make('badan_usaha')->label('Nama usaha (untuk halaman legal)'),
                TextInput::make('whatsapp')->label('Nomor WhatsApp')->helperText('Format 62…, tanpa spasi. Dipakai semua tombol WhatsApp di situs.')->required()->regex('/^62\d{8,13}$/'),
                TextInput::make('email')->label('Email penjualan')->email(),
                TextInput::make('alamat')->label('Alamat singkat')->columnSpanFull(),
                TextInput::make('domain')->label('Domain tampil di kaki situs'),
                TextInput::make('footer')->label('Teks kaki situs')->helperText('{tahun} diganti tahun berjalan.'),
            ]),
            Section::make('Pembayaran')->description('Rekening resmi yang dikirim ke pelanggan setelah pesanan dikonfirmasi. Pastikan atas nama usaha atau pemilik yang sah.')->schema([
                Repeater::make('rekening')->label('Rekening')->schema([
                    TextInput::make('bank')->label('Bank')->required(),
                    TextInput::make('nomor')->label('Nomor rekening')->required(),
                    TextInput::make('atas_nama')->label('Atas nama')->required(),
                ])->columns(3)->defaultItems(0)->addActionLabel('Tambah rekening'),
            ]),
            Section::make('Mesin pencari')->description('Selama masa uji coba biarkan mati: Google dan mesin pencari lain diminta tidak membaca dan tidak menampilkan situs ini.')->schema([
                \Filament\Forms\Components\Toggle::make('boleh_indeks')->label('Izinkan Google dan mesin pencari membaca situs')
                    ->helperText('Nyalakan saat situs siap diumumkan. Setelah dinyalakan, kirim sitemap (alamat-situs/sitemap.xml) di Google Search Console.'),
            ]),
            Section::make('Persediaan dan penjualan')->description('Nyalakan setelah stok awal diisi lewat Opname. Selama mati, website tidak menampilkan status stok dan pesanan tidak memotong stok.')->schema([
                \Filament\Forms\Components\Toggle::make('stok_aktif')->label('Hubungkan stok ke penjualan')
                    ->helperText('Bila menyala: website menampilkan Tersedia / Sisa sedikit / Habis, pembelian dibatasi sesuai stok (kecuali varian pre-order), stok dicadangkan saat pesanan dikonfirmasi dan keluar saat dikirim.'),
            ]),
            Section::make('Aturan belanja')->columns(2)->schema([
                TextInput::make('min_belanja')->label('Minimal belanja (Rp)')->numeric()->minValue(0)->default(0)->helperText('Isi 0 bila tidak ada minimal.'),
                Textarea::make('catatan_pesanan')->label('Catatan di halaman checkout')->rows(2)->helperText('Opsional, mis. jadwal pengiriman.'),
            ]),
        ])->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan pengaturan')->submit('simpan')
                            ->visible(fn () => (bool) auth()->user()?->can('pengaturan.ubah')),
                    ]),
                ]),
        ]);
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('pengaturan.ubah'), 403);
        $baru = $this->form->getState();
        $lama = (array) Setting::ambil('situs', []);
        $baru['min_belanja'] = (int) ($baru['min_belanja'] ?? 0);
        $baru['stok_aktif'] = (bool) ($baru['stok_aktif'] ?? false);
        $baru['boleh_indeks'] = (bool) ($baru['boleh_indeks'] ?? false);
        $baru['rekening'] = array_values((array) ($baru['rekening'] ?? []));
        Setting::simpan('situs', array_merge($lama, $baru));
        Cache::forget('situs:cfg');
        Notification::make()->title('Pengaturan tersimpan')->success()->send();
    }
}
