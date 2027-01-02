<?php

namespace App\Filament\Pages;

use App\Models\Account;
use App\Models\FixedAsset;
use App\Support\Pembukuan;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;

class PengaturanKeuangan extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Pengaturan keuangan';

    protected static ?string $title = 'Pengaturan keuangan';
    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';


    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'pengaturan-keuangan';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('keuangan.lihat');
    }

    private static function bolehUbah(): bool
    {
        return (bool) auth()->user()?->can('keuangan.ubah');
    }

    /** Akun yang diisi di saldo awal (aset tetap diambil dari daftar aset, modal dihitung otomatis). */
    private static function akunSaldoAwal()
    {
        return Account::query()->where('is_active', true)->whereIn('type', ['Aset', 'Kewajiban'])
            ->whereNotIn('key', ['aset_tetap', 'akumulasi'])->orWhere(fn ($q) => $q->whereNull('key')->where('is_active', true)->whereIn('type', ['Aset', 'Kewajiban']))
            ->orderBy('sort')->orderBy('code')->get()->reject(fn ($a) => in_array($a->key, ['aset_tetap', 'akumulasi'], true))->unique('id');
    }

    public function mount(): void
    {
        $cfg = Pembukuan::cfg();
        $isi = [];
        foreach (self::akunSaldoAwal() as $a) {
            $isi['sa_'.$a->id] = $cfg['saldo_awal'][$a->id] ?? null;
        }
        $this->form->fill($isi + [
            'akun_tunai' => Pembukuan::akunTunai(), 'akun_transfer' => Pembukuan::akunTransfer(),
            'kanal' => array_merge(['web' => null, 'chat' => null, 'marketplace' => null, 'live' => null, 'toko' => null], (array) ($cfg['akun_kanal'] ?? [])),
            'tutup_sampai' => $cfg['tutup_sampai'] ?? Carbon::parse(Pembukuan::mulai())->subDay()->max(today()->startOfMonth()->subDay())->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $mulai = Pembukuan::mulai();
        $saran = Pembukuan::saranSaldoAwal();
        $kas = fn () => Account::query()->kas()->pluck('name', 'id');
        $akun = self::akunSaldoAwal();
        $field = fn (Account $a) => \App\Filament\Forms\Components\Rupiah::make('sa_'.$a->id)->label($a->name)->numeric()->integer()->prefix('Rp')->live(onBlur: true)
            ->helperText(match ($a->key) {
                'persediaan' => 'Nilai stok per '.Carbon::parse($mulai)->translatedFormat('j M Y').' menurut Gudang: '.Pembukuan::rp($saran['persediaan']).'.',
                'hutang_usaha' => 'Sisa hutang nota sebelum tanggal mulai: '.Pembukuan::rp($saran['hutang_usaha']).'.',
                default => null,
            });
        $terkunci = Pembukuan::terkunci($mulai);

        return $schema->disabled(! self::bolehUbah())->components([
            Section::make('Saldo awal per '.Carbon::parse($mulai)->translatedFormat('j F Y'))
                ->description('Isi posisi keuangan saat pembukuan dimulai. Kosongkan yang tidak ada. Modal awal dihitung otomatis sebagai selisihnya.')
                ->columns(3)->disabled($terkunci)
                ->schema([
                    Placeholder::make('k_aset')->hiddenLabel()->columnSpanFull()->content(new HtmlString('<b>Aset</b>')),
                    ...$akun->where('type', 'Aset')->map($field)->values()->all(),
                    Placeholder::make('aset_tetap')->label('Aset tetap (dari menu Aset tetap)')->columnSpanFull()
                        ->content(function () use ($mulai) {
                            $aset = FixedAsset::query()->where('funding', 'Saldo awal')->whereDate('acquired_on', '<', $mulai)->get();
                            if ($aset->isEmpty()) {
                                return new HtmlString('Belum ada. Tambahkan aset yang sudah dimiliki di <a class="atb-tautan" href="'.e(\App\Filament\Resources\FixedAssets\FixedAssetResource::getUrl('create')).'">Aset tetap</a> dengan tanggal perolehan sebelum '.e(Carbon::parse($mulai)->translatedFormat('j M Y')).'.');
                            }
                            $hari = Carbon::parse($mulai)->subDay()->toDateString();

                            return $aset->count().' aset, nilai buku '.Pembukuan::rp($aset->sum(fn ($a) => $a->nilaiBuku($hari))).' (harga perolehan '.Pembukuan::rp($aset->sum('cost')).').';
                        }),
                    Placeholder::make('k_kew')->hiddenLabel()->columnSpanFull()->content(new HtmlString('<b>Kewajiban</b>')),
                    ...$akun->where('type', 'Kewajiban')->map($field)->values()->all(),
                    Placeholder::make('modal')->label('Modal awal (otomatis)')->columnSpanFull()
                        ->content(function (Get $get) use ($akun, $mulai) {
                            $aset = $akun->where('type', 'Aset')->sum(fn ($a) => (int) $get('sa_'.$a->id) * ($a->is_contra ? -1 : 1));
                            $hari = Carbon::parse($mulai)->subDay()->toDateString();
                            $aset += FixedAsset::query()->where('funding', 'Saldo awal')->whereDate('acquired_on', '<', $mulai)->get()->sum(fn ($a) => $a->nilaiBuku($hari));
                            $kew = $akun->where('type', 'Kewajiban')->sum(fn ($a) => (int) $get('sa_'.$a->id));

                            return new HtmlString('<b style="font-size:17px">'.e(Pembukuan::rp($aset - $kew)).'</b> <span class="at-hpp-ket">= aset '.e(Pembukuan::rp($aset)).' − kewajiban '.e(Pembukuan::rp($kew)).'</span>');
                        }),
                    Actions::make([
                        Action::make('simpanSaldoAwal')->label('Simpan saldo awal')->icon(Heroicon::OutlinedCheck)->visible(self::bolehUbah() && ! $terkunci)
                            ->action(fn () => $this->simpanSaldoAwal()),
                    ])->columnSpanFull(),
                ]),

            Section::make('Akun bawaan')->description('Ke mana uang penjualan masuk dan dari mana pembayaran pemasok keluar bila tidak dipilih.')->columns(3)
                ->schema([
                    Select::make('akun_tunai')->label('Pembayaran tunai')->options($kas)->native(false)->required(),
                    Select::make('akun_transfer')->label('Pembayaran transfer')->options($kas)->native(false)->required(),
                    Placeholder::make('k_kanal')->hiddenLabel()->columnSpanFull()->content(new HtmlString('<b>Uang penjualan per kanal</b> <span class="at-hpp-ket">(kosong = otomatis: marketplace ke Saldo marketplace, tunai/toko ke kas tunai, lainnya ke rekening transfer)</span>')),
                    Select::make('kanal.web')->label('Website')->options($kas)->native(false)->placeholder('Otomatis'),
                    Select::make('kanal.chat')->label('Chat / WhatsApp')->options($kas)->native(false)->placeholder('Otomatis'),
                    Select::make('kanal.marketplace')->label('Marketplace')->options($kas)->native(false)->placeholder('Otomatis'),
                    Select::make('kanal.live')->label('Live')->options($kas)->native(false)->placeholder('Otomatis'),
                    Select::make('kanal.toko')->label('Toko / langsung')->options($kas)->native(false)->placeholder('Otomatis'),
                    Actions::make([
                        Action::make('simpanAkun')->label('Simpan akun bawaan')->icon(Heroicon::OutlinedCheck)->color('gray')->visible(self::bolehUbah())
                            ->action(fn () => $this->simpanAkun()),
                    ])->columnSpanFull(),
                ]),

            Section::make('Tutup buku')->columns(3)
                ->description(fn () => Pembukuan::tutupSampai()
                    ? 'Buku sudah ditutup sampai '.Carbon::parse(Pembukuan::tutupSampai())->translatedFormat('j F Y').'. Catatan pada tanggal itu dan sebelumnya tidak bisa diubah.'
                    : 'Belum ada periode yang ditutup. Tutup buku setiap akhir bulan setelah semua catatan dicek, agar laporan bulan itu tidak berubah.')
                ->schema([
                    DatePicker::make('tutup_sampai')->label('Tutup sampai tanggal')->native(false)->maxDate(today())->minDate(Carbon::parse($mulai)->subDay()),
                    Actions::make([
                        $this->aksiDenganSandi('tutupBuku', 'Tutup buku', Heroicon::OutlinedLockClosed, fn () => $this->tutupBuku())->visible(self::bolehUbah()),
                        $this->aksiDenganSandi('bukaBuku', 'Buka kembali', Heroicon::OutlinedLockOpen, fn () => $this->bukaBuku())->color('gray')
                            ->visible(fn () => Pembukuan::tutupSampai() && auth()->user()?->hasRole('Superadmin')),
                    ])->columnSpan(2)->verticallyAlignEnd(),
                ]),

            Section::make('Pemeliharaan')->collapsed()
                ->description('Bila ada transaksi yang belum terjurnal (mis. sebelum menu Keuangan dipasang), jalankan sinkron. Aman dijalankan berulang.')
                ->schema([
                    Actions::make([
                        Action::make('sinkron')->label('Sinkronkan jurnal otomatis')->icon(Heroicon::OutlinedArrowPath)->color('gray')->visible(self::bolehUbah())
                            ->requiresConfirmation()->modalDescription('Semua penjualan, mutasi stok, pembelian, pembayaran, uang masuk/keluar, dan aset sejak tanggal mulai dijurnal ulang.')
                            ->action(function () {
                                $h = Pembukuan::sinkronSemua();
                                \App\Support\Aktivitas::aksi('Keuangan', 'Sinkron jurnal otomatis', null, $h);
                                Notification::make()->title('Sinkron selesai')->body(array_sum($h).' sumber diperiksa.')->success()->send();
                            }),
                    ]),
                ]),
        ])->statePath('data');
    }

    private function aksiDenganSandi(string $nama, string $label, $ikon, \Closure $lakukan): Action
    {
        return Action::make($nama)->label($label)->icon($ikon)
            ->modalHeading($label)->modalDescription('Masukkan kata sandi akun kamu untuk melanjutkan.')->modalWidth('md')
            ->schema([TextInput::make('kata_sandi')->label('Kata sandi')->password()->revealable()->required()])
            ->action(function (array $data) use ($lakukan) {
                if (! Hash::check((string) $data['kata_sandi'], (string) auth()->user()->password)) {
                    Notification::make()->title('Kata sandi salah')->danger()->send();

                    return;
                }
                $lakukan();
            });
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([Form::make([EmbeddedSchema::make('form')])->id('form')]);
    }

    private function simpanSaldoAwal(): void
    {
        abort_unless(self::bolehUbah(), 403);
        $isi = [];
        foreach ($this->data as $k => $v) {
            if (str_starts_with($k, 'sa_') && (int) $v) {
                $isi[(int) substr($k, 3)] = (int) $v;
            }
        }
        $pertama = ! \App\Models\Journal::query()->where('source_key', 'saldo-awal')->exists();
        Pembukuan::simpanSaldoAwal($isi);
        \App\Support\Aktivitas::aksi('Keuangan', 'Saldo awal disimpan', null, ['Jumlah akun diisi' => count($isi)]);
        if ($pertama) {
            Pembukuan::sinkronSemua(); // jurnal transaksi sejak tanggal mulai yang terjadi sebelum menu ini dipasang
        }
        Notification::make()->title('Saldo awal tersimpan')->success()->send();
    }

    private function simpanAkun(): void
    {
        abort_unless(self::bolehUbah(), 403);
        Pembukuan::simpanCfg([
            'akun_tunai' => (int) $this->data['akun_tunai'], 'akun_transfer' => (int) $this->data['akun_transfer'],
            'akun_kanal' => array_filter(array_map('intval', (array) ($this->data['kanal'] ?? []))),
        ]);
        Notification::make()->title('Akun bawaan tersimpan')->body('Berlaku untuk transaksi berikutnya.')->success()->send();
    }

    private function tutupBuku(): void
    {
        abort_unless(self::bolehUbah(), 403);
        $t = filled($this->data['tutup_sampai'] ?? null) ? Carbon::parse($this->data['tutup_sampai'])->toDateString() : null;
        if (! $t) {
            Notification::make()->title('Pilih tanggal')->danger()->send();

            return;
        }
        if (Pembukuan::tutupSampai() && $t < Pembukuan::tutupSampai() && ! auth()->user()->hasRole('Superadmin')) {
            Notification::make()->title('Hanya Superadmin yang bisa memundurkan tanggal tutup buku')->danger()->send();

            return;
        }
        // penyusutan bulan-bulan yang ikut ditutup diposting lebih dulu
        Pembukuan::susutkan(Carbon::parse($t)->isLastOfMonth() ? $t : Carbon::parse($t)->startOfMonth()->subDay()->toDateString());
        Pembukuan::simpanCfg(['tutup_sampai' => $t]);
        \App\Support\Aktivitas::aksi('Keuangan', 'Tutup buku sampai '.Carbon::parse($t)->translatedFormat('j F Y'));
        Notification::make()->title('Buku ditutup sampai '.Carbon::parse($t)->translatedFormat('j F Y'))->success()->send();
    }

    private function bukaBuku(): void
    {
        abort_unless(auth()->user()?->hasRole('Superadmin'), 403);
        Pembukuan::simpanCfg(['tutup_sampai' => null]);
        \App\Support\Aktivitas::aksi('Keuangan', 'Tutup buku dibatalkan (dibuka kembali)');
        Notification::make()->title('Tutup buku dibatalkan')->success()->send();
    }
}
