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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Identitas situs, kontak, rekening pembayaran, dan aturan belanja. Disimpan di tabel settings (kunci "situs"). */
class PengaturanSitus extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan situs';

    protected static ?string $title = 'Pengaturan situs';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    /** false = mode lihat, true = mode ubah. */
    public bool $ubah = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('pengaturan.lihat');
    }

    private static function superadmin(): bool
    {
        return (bool) auth()->user()?->hasRole('Superadmin');
    }

    public function mount(): void
    {
        $this->isiForm();
    }

    private static function bolehUbah(): bool
    {
        return (bool) auth()->user()?->can('pengaturan.ubah');
    }

    private function isiForm(): void
    {
        $this->form->fill(array_merge(
            ['harga_saluran' => \App\Support\Harga::BAWAAN, 'harga_pembulatan' => '900', 'popup_pemicu' => 'diam', 'popup_tunda' => 15, 'ongkir_langsung_bayar' => true, 'ongkir_kurir' => ['jne', 'pos', 'sicepat', 'jnt'], 'ongkir_berat_bawaan' => 1000],
            (array) Setting::ambil('situs', [])
        ));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->disabled(fn () => ! (self::bolehUbah() && $this->ubah))->components([
            \Filament\Schemas\Components\Tabs::make('pengaturan')->persistTabInQueryString()->columnSpanFull()->tabs([
                \Filament\Schemas\Components\Tabs\Tab::make('Identitas & kontak')->icon(Heroicon::OutlinedBuildingStorefront)->schema([
                    Section::make('Identitas dan kontak')->columns(2)->schema([
                        TextInput::make('nama')->label('Nama toko')->required(),
                        TextInput::make('badan_usaha')->label('Nama usaha (untuk halaman legal)'),
                        \App\Filament\Forms\Components\Telepon::make('whatsapp')->label('Nomor WhatsApp')->helperText('Format 62…, tanpa spasi. Dipakai semua tombol WhatsApp di situs.')->required()->regex('/^62\d{8,13}$/'),
                        TextInput::make('email')->label('Email penjualan')->email(),
                        TextInput::make('alamat')->label('Alamat singkat')->columnSpanFull(),
                        TextInput::make('domain')->label('Domain tampil di kaki situs'),
                        TextInput::make('footer')->label('Teks kaki situs')->helperText('{tahun} diganti tahun berjalan.'),
                    ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Pembayaran & belanja')->icon(Heroicon::OutlinedBanknotes)->schema([
                    Section::make('Pembayaran')->description('Rekening resmi yang dikirim ke pelanggan setelah pesanan dikonfirmasi. Pastikan atas nama usaha atau pemilik yang sah.')->schema([
                        Repeater::make('rekening')->label('Rekening')->schema([
                            ...\App\Support\Bank::isian('bank', 'Bank', true),
                            TextInput::make('nomor')->label('Nomor rekening')->required(),
                            TextInput::make('atas_nama')->label('Atas nama')->required(),
                        ])->columns(3)->defaultItems(0)->addActionLabel('Tambah rekening'),
                    ]),
                    Section::make('Aturan belanja')->columns(2)->schema([
                        \App\Filament\Forms\Components\Rupiah::make('min_belanja')->label('Minimal belanja (Rp)')->numeric()->minValue(0)->default(0)->helperText('Isi 0 bila tidak ada minimal.'),
                        Textarea::make('catatan_pesanan')->label('Catatan di halaman checkout')->rows(2)->helperText('Opsional, mis. jadwal pengiriman.'),
                    ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Harga jual')->icon(Heroicon::OutlinedCalculator)->visible(fn () => \App\Support\Stok::bolehLihatHarga())->schema([
                    Section::make('Saluran penjualan')->description('Dipakai untuk saran harga jual di Resep dan Produk. Perbarui potongan marketplace bila tarifnya berubah.')->schema([
                        Repeater::make('harga_saluran')->hiddenLabel()->defaultItems(0)->reorderable()->addActionLabel('Tambah saluran')
                            ->default(\App\Support\Harga::BAWAAN)
                            ->table([
                                \Filament\Forms\Components\Repeater\TableColumn::make('Saluran')->markAsRequired()->width('26%'),
                                \Filament\Forms\Components\Repeater\TableColumn::make('Jenis')->width('20%'),
                                \Filament\Forms\Components\Repeater\TableColumn::make('Potongan / diskon')->width('16%'),
                                \Filament\Forms\Components\Repeater\TableColumn::make('Biaya per pesanan')->width('18%'),
                                \Filament\Forms\Components\Repeater\TableColumn::make('Target margin')->width('16%'),
                            ])
                            ->schema([
                                TextInput::make('nama')->required()->maxLength(60),
                                \Filament\Forms\Components\Select::make('jenis')->options(['langsung' => 'Langsung', 'marketplace' => 'Marketplace', 'reseller' => 'Reseller'])->default('langsung')->required()->selectablePlaceholder(false),
                                TextInput::make('potongan')->numeric()->minValue(0)->maxValue(90)->default(0)->suffix('%'),
                                \App\Filament\Forms\Components\Rupiah::make('biaya')->numeric()->minValue(0)->default(0)->prefix('Rp'),
                                TextInput::make('margin')->numeric()->minValue(0)->maxValue(90)->default(40)->suffix('%'),
                            ]),
                        \Filament\Forms\Components\Placeholder::make('ket_saluran')->hiddenLabel()->content(new \Illuminate\Support\HtmlString(
                            '<ul style="font-size:13px;line-height:1.6;opacity:.8;list-style:disc;padding-left:1.2rem">'
                            .'<li><b>Langsung</b> (website/WhatsApp): potongan = biaya pembayaran bila ada.</li>'
                            .'<li><b>Marketplace</b>: potongan = total biaya admin/layanan %, biaya per pesanan = biaya proses tetap.</li>'
                            .'<li><b>Reseller</b>: potongan = diskon dari harga website; target margin = margin minimum yang masih diterima.</li>'
                            .'<li>Margin bersih = (harga − potongan − biaya per pesanan − HPP) ÷ harga.</li></ul>')),
                    ]),
                    Section::make('Pembulatan')->schema([
                        \Filament\Forms\Components\Select::make('harga_pembulatan')->label('Bulatkan saran harga')->native(false)->default('900')->selectablePlaceholder(false)
                            ->options(['900' => 'Berakhiran 900 (mis. Rp 20.900)', '500' => 'Ke atas, kelipatan Rp 500', '100' => 'Ke atas, kelipatan Rp 100']),
                    ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Ongkir')->icon(Heroicon::OutlinedTruck)->schema([
                    Section::make('Ongkir otomatis (RajaOngkir)')->columns(2)
                        ->description(fn () => \App\Support\Ongkir::kunci()
                            ? 'Kunci API RajaOngkir sudah terpasang. Pelanggan memilih kecamatan dan kurir di checkout, ongkir langsung dihitung.'
                            : 'Kunci API RajaOngkir belum diisi. Superadmin mengisinya di bagian "Kunci API RajaOngkir" di bawah.')
                        ->headerActions([
                            Action::make('ujiOngkir')->label('Cek koneksi')->icon(Heroicon::OutlinedSignal)->color('gray')
                                ->action(function () {
                                    [$ok, $pesan] = \App\Support\Ongkir::uji();
                                    Notification::make()->title($ok ? 'RajaOngkir terhubung' : 'RajaOngkir belum terhubung')->body($pesan)->{$ok ? 'success' : 'danger'}()->send();
                                }),
                        ])
                        ->schema([
                            Section::make('Kunci API RajaOngkir')->columnSpanFull()->compact()->secondary()
                                ->description('Khusus Superadmin. Ambil di dashboard Komerce Collaborator › Developer › Settings › Api Key, baris "Shipping Cost" › Show Key. Disimpan terenkripsi.')
                                ->visible(fn () => self::superadmin())
                                ->schema([
                                    TextInput::make('rajaongkir_key_baru')->label('Kunci Shipping Cost')->password()->revealable()
                                        ->autocomplete('new-password')->maxLength(200)
                                        ->placeholder(fn () => match (\App\Support\Ongkir::sumberKunci()[1]) {
                                            'pengaturan' => 'Tersimpan '.\App\Support\Ongkir::kunciSamar().' (kosongkan bila tidak diganti)',
                                            'env' => 'Memakai kunci dari .env '.\App\Support\Ongkir::kunciSamar().' (isi untuk mengganti)',
                                            default => 'Tempel kunci di sini',
                                        })
                                        ->helperText('Setelah menyimpan, klik "Cek koneksi".'),
                                    \Filament\Forms\Components\Toggle::make('rajaongkir_key_hapus')->label('Hapus kunci yang tersimpan')
                                        ->visible(fn () => \App\Support\Ongkir::sumberKunci()[1] === 'pengaturan'),
                                ]),
                            \Filament\Forms\Components\Toggle::make('ongkir_aktif')->label('Hitung ongkir otomatis di checkout')->columnSpanFull()
                                ->helperText('Bila mati atau RajaOngkir sedang gangguan, checkout tetap bisa dipakai dan ongkir dikonfirmasi admin lewat WhatsApp seperti sebelumnya.'),
                            \Filament\Forms\Components\Select::make('ongkir_asal_id')->label('Dikirim dari (kecamatan gudang)')->searchable()->columnSpanFull()
                                ->getSearchResultsUsing(function (string $search) {
                                    $hasil = \App\Support\Ongkir::cariTujuan($search) ?? [];
                                    foreach ($hasil as $h) {
                                        Cache::put('ongkir:label:'.$h['id'], $h['label'], now()->addHour());
                                    }

                                    return collect($hasil)->pluck('label', 'id')->all();
                                })
                                ->getOptionLabelUsing(fn ($value) => Cache::get('ongkir:label:'.$value) ?? (\App\Support\Situs::cfg('ongkir_asal_label') ?: 'ID '.$value))
                                ->live()->afterStateUpdated(fn ($state, $set) => $set('ongkir_asal_label', Cache::get('ongkir:label:'.$state)))
                                ->helperText('Ketik nama kecamatan atau desa gudang, mis. "Cisaga".'),
                            \Filament\Forms\Components\Hidden::make('ongkir_asal_label'),
                            \Filament\Forms\Components\CheckboxList::make('ongkir_kurir')->label('Kurir yang ditawarkan')->options(\App\Support\Ongkir::KURIR)
                                ->columns(3)->columnSpanFull()->default(['jne', 'pos', 'sicepat', 'jnt'])
                                ->helperText('Semakin banyak kurir, semakin lama hitungan ongkir. Empat sampai enam kurir sudah cukup.'),
                            TextInput::make('ongkir_berat_bawaan')->label('Berat bawaan per barang (gram)')->numeric()->minValue(1)->default(1000)
                                ->helperText('Dipakai bila berat varian belum diisi di data produk.'),
                            \Filament\Forms\Components\Toggle::make('ongkir_langsung_bayar')->label('Pesanan dengan ongkir otomatis langsung "Menunggu bayar"')->default(true)->inline(false)
                                ->helperText('Pelanggan langsung melihat total dan rekening. Matikan bila admin ingin mengecek setiap pesanan dulu.'),
                        ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Stok')->icon(Heroicon::OutlinedArchiveBox)->schema([
                    Section::make('Persediaan dan penjualan')->description('Nyalakan setelah stok awal diisi lewat Opname. Selama mati, website tidak menampilkan status stok dan pesanan tidak memotong stok.')->schema([
                        \Filament\Forms\Components\Toggle::make('stok_aktif')->label('Hubungkan stok ke penjualan')
                            ->helperText('Bila menyala: website menampilkan Tersedia / Sisa sedikit / Habis, pembelian dibatasi sesuai stok (kecuali varian pre-order), stok dicadangkan saat pesanan dikonfirmasi dan keluar saat dikirim.'),
                    ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Popup promo')->icon(Heroicon::OutlinedMegaphone)->schema([
                    Section::make('Popup promo')->columns(2)->description('Kapan popup promo muncul di website. Isi popupnya diatur di Penjualan › Popup promo.')->schema([
                        \Filament\Forms\Components\Select::make('popup_pemicu')->label('Muncul saat')->options([
                            'diam' => 'Pengunjung diam (tidak menggulir/menyentuh) selama waktu tunggu',
                            'waktu' => 'Waktu tunggu sejak halaman dibuka',
                        ])->default('diam')->selectablePlaceholder(false),
                        TextInput::make('popup_tunda')->label('Waktu tunggu (detik)')->numeric()->minValue(0)->maxValue(600)->default(15)
                            ->helperText('Bawaan 15 detik. Popup bisa punya waktu tunggu sendiri.'),
                    ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Mesin pencari')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    Section::make('Mesin pencari')->description('Selama masa uji coba biarkan mati: Google dan mesin pencari lain diminta tidak membaca dan tidak menampilkan situs ini.')->schema([
                        \Filament\Forms\Components\Toggle::make('boleh_indeks')->label('Izinkan Google dan mesin pencari membaca situs')
                            ->helperText('Nyalakan saat situs siap diumumkan. Setelah dinyalakan, kirim sitemap (alamat-situs/sitemap.xml) di Google Search Console.'),
                    ]),
                ]),
            ]),
        ])->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ubahPengaturan')->label('Ubah pengaturan')->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn () => self::bolehUbah() && ! $this->ubah)
                ->action(fn () => $this->ubah = true),
            Action::make('batalUbah')->label('Batal')->color('gray')
                ->visible(fn () => $this->ubah)
                ->action(function () {
                    $this->ubah = false;
                    $this->isiForm();
                    $this->resetValidation();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->extraAttributes(fn () => ['class' => $this->ubah ? 'at-pengaturan-ubah' : 'at-pengaturan-lihat'])
                ->footer([
                    Actions::make([
                        $this->aksiSimpan(),
                        Action::make('batalBawah')->label('Batal')->color('gray')
                            ->visible(fn () => $this->ubah)
                            ->action(function () {
                                $this->ubah = false;
                                $this->isiForm();
                                $this->resetValidation();
                            }),
                    ]),
                ]),
        ]);
    }

    /** Simpan wajib memasukkan kata sandi akun yang sedang masuk. */
    private function aksiSimpan(): Action
    {
        return Action::make('simpan')->label('Simpan pengaturan')->icon(Heroicon::OutlinedLockClosed)
            ->visible(fn () => self::bolehUbah() && $this->ubah)
            ->modalHeading('Konfirmasi dengan kata sandi')
            ->modalDescription('Untuk keamanan, masukkan kata sandi akun kamu sebelum pengaturan disimpan.')
            ->modalIcon(Heroicon::OutlinedLockClosed)
            ->modalSubmitActionLabel('Simpan')
            ->modalWidth('md')
            ->schema([
                TextInput::make('kata_sandi')->label('Kata sandi')->password()->revealable()->required()
                    ->autocomplete('current-password'),
            ])
            ->action(function (array $data, Action $action) {
                $kunci = 'simpan-pengaturan:'.auth()->id();
                if (RateLimiter::tooManyAttempts($kunci, 5)) {
                    Notification::make()->title('Terlalu banyak percobaan')
                        ->body('Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.')->danger()->send();
                    $action->halt();
                }
                if (! Hash::check((string) ($data['kata_sandi'] ?? ''), (string) auth()->user()->password)) {
                    RateLimiter::hit($kunci, 60);
                    throw ValidationException::withMessages(['mountedActions.0.data.kata_sandi' => 'Kata sandi salah.']);
                }
                RateLimiter::clear($kunci);
                try {
                    $this->form->validate();
                } catch (ValidationException $e) {
                    $galat = $e->validator->errors();
                    Notification::make()->title('Ada isian yang perlu diperbaiki')
                        ->body(collect($galat->all())->unique()->take(3)->implode(' '))->danger()->send();
                    $this->setErrorBag($galat);
                    $action->cancel();
                }
                $this->simpanData();
                $this->ubah = false;
                $this->isiForm();
            });
    }

    /** Tidak public: hanya bisa dipanggil dari aksi Simpan yang sudah memeriksa kata sandi. */
    private function simpanData(): void
    {
        abort_unless(self::bolehUbah(), 403);
        $baru = $this->form->getState();
        $lama = (array) Setting::ambil('situs', []);

        // Kunci API disimpan terpisah (terenkripsi) dan hanya boleh diubah Superadmin
        $kunciBaru = trim((string) ($baru['rajaongkir_key_baru'] ?? ''));
        $hapusKunci = (bool) ($baru['rajaongkir_key_hapus'] ?? false);
        unset($baru['rajaongkir_key_baru'], $baru['rajaongkir_key_hapus'], $lama['rajaongkir_key_baru'], $lama['rajaongkir_key_hapus']);
        if (self::superadmin() && ($kunciBaru !== '' || $hapusKunci)) {
            \App\Support\Ongkir::simpanKunci($hapusKunci && $kunciBaru === '' ? null : trim($kunciBaru, " \t\"'"));
        }
        $this->data['rajaongkir_key_baru'] = null;
        $this->data['rajaongkir_key_hapus'] = false;
        $baru['min_belanja'] = (int) ($baru['min_belanja'] ?? 0);
        $baru['stok_aktif'] = (bool) ($baru['stok_aktif'] ?? false);
        $baru['boleh_indeks'] = (bool) ($baru['boleh_indeks'] ?? false);
        $baru['ongkir_aktif'] = (bool) ($baru['ongkir_aktif'] ?? false);
        if (array_key_exists('harga_saluran', $baru)) {
            $baru['harga_saluran'] = array_values(array_map(fn ($x) => [
                'nama' => (string) ($x['nama'] ?? ''), 'jenis' => $x['jenis'] ?? 'langsung',
                'potongan' => (float) ($x['potongan'] ?? 0), 'biaya' => (int) ($x['biaya'] ?? 0), 'margin' => (float) ($x['margin'] ?? 0),
            ], (array) $baru['harga_saluran']));
        }
        $baru['popup_pemicu'] = ($baru['popup_pemicu'] ?? 'diam') === 'waktu' ? 'waktu' : 'diam';
        $baru['popup_tunda'] = max(0, min(600, (int) ($baru['popup_tunda'] ?? 15)));
        $baru['ongkir_langsung_bayar'] = (bool) ($baru['ongkir_langsung_bayar'] ?? true);
        $baru['ongkir_asal_id'] = ($baru['ongkir_asal_id'] ?? null) ? (int) $baru['ongkir_asal_id'] : null;
        $baru['ongkir_berat_bawaan'] = max(1, (int) ($baru['ongkir_berat_bawaan'] ?? 1000));
        $baru['ongkir_kurir'] = array_values((array) ($baru['ongkir_kurir'] ?? []));
        $baru['rekening'] = array_values((array) ($baru['rekening'] ?? []));
        Setting::simpan('situs', array_merge($lama, $baru));
        Cache::forget('situs:cfg');
        Notification::make()->title('Pengaturan tersimpan')->success()->send();
    }
}
