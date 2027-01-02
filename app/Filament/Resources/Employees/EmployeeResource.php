<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Concerns\Berizin;
use App\Filament\Forms\Components\Rupiah;
use App\Filament\Resources\Employees\Pages;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Position;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Karyawan: data diri, jabatan utama + rangkap, cabang penempatan, pajak & BPJS.
 * Admin (sdm.lihat) hanya melihat; NIK/NPWP untuk sdm.ubah; rekening & upah hanya untuk sdm.gaji (Owner & Superadmin).
 */
class EmployeeResource extends Resource
{
    use Berizin;

    protected static string $izin = 'sdm';

    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?string $navigationLabel = 'Karyawan';

    protected static ?string $modelLabel = 'karyawan';

    protected static ?string $pluralModelLabel = 'Karyawan';

    protected static ?string $slug = 'sdm/karyawan';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function bolehGaji(): bool
    {
        return (bool) auth()->user()?->can('sdm.gaji');
    }

    public static function form(Schema $schema): Schema
    {
        $gaji = static::bolehGaji();
        $ubah = static::bolehUbah();

        return $schema->columns(1)->components([
            Tabs::make('karyawan')->persistTabInQueryString()->tabs([
                Tab::make('Data diri')->icon(Heroicon::OutlinedUser)->schema([
                    Section::make()->columns(3)->schema([
                        FileUpload::make('photo')->label('Foto')->image()->avatar()->disk('public')->directory('karyawan')->columnSpan(1),
                        TextInput::make('name')->label('Nama lengkap')->required()->maxLength(255)->columnSpan(2),
                        TextInput::make('nickname')->label('Nama panggilan')->maxLength(60),
                        TextInput::make('code')->label('Nomor karyawan')->placeholder('Otomatis, mis. KRY-001')->unique(ignoreRecord: true)->maxLength(20),
                        Select::make('gender')->label('Jenis kelamin')->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])->native(false),
                        DatePicker::make('birth_date')->label('Tanggal lahir')->native(false)->maxDate(today()),
                        TextInput::make('phone')->label('Nomor WhatsApp')->tel()->maxLength(30),
                        TextInput::make('nik')->label('NIK (KTP)')->maxLength(20)->visible($ubah)
                            ->helperText('Disimpan terenkripsi.'),
                        Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
                        TextInput::make('emergency_name')->label('Kontak darurat')->maxLength(120),
                        TextInput::make('emergency_phone')->label('Nomor kontak darurat')->tel()->maxLength(30),
                    ]),
                ]),
                Tab::make('Pekerjaan')->icon(Heroicon::OutlinedBriefcase)->schema([
                    Section::make()->columns(3)->schema([
                        Select::make('branch_id')->label('Cabang penempatan')->options(fn () => Branch::pilihan())->required()->native(false)
                            ->default(fn () => Branch::pusatId())->live(),
                        Select::make('position_id')->label('Jabatan utama')->searchable()->required()->live()
                            ->options(fn () => static::pilihanJabatan()),
                        Select::make('rangkap')->label('Jabatan rangkap')->relationship('rangkap', 'name')->multiple()->preload()->searchable()
                            ->options(fn () => static::pilihanJabatan())
                            ->helperText('Selama tim kecil, satu orang boleh memegang beberapa jabatan.'),
                        Placeholder::make('atasan_tampil')->label('Atasan langsung')
                            ->content(fn (?Employee $record, Get $get) => static::atasanDari($get('position_id'), $get('branch_id'))),
                        Select::make('work_type')->label('Jenis kerja')->options(Employee::JENIS_KERJA)->default('Bulanan')->required()->native(false),
                        Select::make('contract')->label('Status kontrak')->options(Employee::KONTRAK)->native(false),
                        DatePicker::make('join_date')->label('Tanggal masuk')->native(false),
                        DatePicker::make('contract_end')->label('Kontrak berakhir')->native(false)->helperText('Untuk kontrak (PKWT).'),
                        Select::make('status')->label('Status')->options(['Aktif' => 'Aktif', 'Keluar' => 'Keluar'])->default('Aktif')->required()->native(false)->live(),
                        DatePicker::make('exit_date')->label('Tanggal keluar')->native(false)->visible(fn (Get $get) => $get('status') === 'Keluar'),
                        TextInput::make('exit_reason')->label('Alasan keluar')->maxLength(190)->columnSpan(2)->visible(fn (Get $get) => $get('status') === 'Keluar'),
                        Select::make('user_id')->label('Akun dashboard')->relationship('user', 'name')->searchable()->preload()
                            ->helperText('Bila karyawan ini juga memakai dashboard.'),
                    ]),
                ]),
                Tab::make('Pajak & BPJS')->icon(Heroicon::OutlinedShieldCheck)->schema([
                    Section::make()->columns(3)->schema([
                        Select::make('ptkp')->label('Status PTKP')->options(Employee::PTKP)->native(false)
                            ->helperText('TK = tidak kawin, K = kawin; angka = jumlah tanggungan. Menentukan kategori TER PPh 21.'),
                        TextInput::make('npwp')->label('NPWP')->maxLength(25)->visible($ubah)->helperText('Disimpan terenkripsi.'),
                        Placeholder::make('kosong1')->hiddenLabel()->content(''),
                        Toggle::make('bpjs_kes')->label('Ikut BPJS Kesehatan')->inline(false),
                        TextInput::make('bpjs_kes_no')->label('Nomor BPJS Kesehatan')->maxLength(30),
                        Placeholder::make('kosong2')->hiddenLabel()->content(''),
                        Toggle::make('bpjs_tk')->label('Ikut BPJS Ketenagakerjaan')->inline(false),
                        TextInput::make('bpjs_tk_no')->label('Nomor BPJS Ketenagakerjaan')->maxLength(30),
                    ]),
                ]),
                Tab::make('Rekening & upah')->icon(Heroicon::OutlinedBanknotes)->visible($gaji)->schema([
                    Section::make()->columns(3)->description('Hanya terlihat oleh Owner dan Superadmin.')->schema([
                        TextInput::make('bank_name')->label('Bank')->maxLength(50)->placeholder('BCA / BRI / Mandiri'),
                        TextInput::make('bank_account')->label('Nomor rekening')->maxLength(30)->helperText('Disimpan terenkripsi.'),
                        TextInput::make('bank_holder')->label('Atas nama')->maxLength(120),
                        Rupiah::make('base_salary')->label('Gaji pokok / bulan')->prefix('Rp')->minValue(0),
                        Rupiah::make('allowance')->label('Tunjangan tetap / bulan')->prefix('Rp')->minValue(0),
                        Rupiah::make('daily_wage')->label('Upah per hari')->prefix('Rp')->minValue(0)->helperText('Untuk karyawan harian.'),
                        Placeholder::make('umk')->hiddenLabel()->columnSpanFull()
                            ->content('Acuan upah minimum Kabupaten Ciamis 2027: Rp 3.000.000 per bulan (mengikuti UMP Jawa Barat). Tarif borongan diatur di menu Jam kerja & borongan.'),
                    ]),
                ]),
                Tab::make('Dokumen & catatan')->icon(Heroicon::OutlinedPaperClip)->visible($ubah)->schema([
                    Section::make()->schema([
                        FileUpload::make('documents')->label('Dokumen (KTP, kontrak, dll.)')->multiple()->disk('local')->directory('karyawan-dokumen')
                            ->visibility('private')->downloadable()->openable()->maxSize(5120)->helperText('Disimpan privat, tidak bisa dibuka publik.'),
                        Textarea::make('notes')->label('Catatan')->rows(3),
                    ]),
                ]),
            ]),
        ]);
    }

    /** Jabatan dikelompokkan per divisi. @return array<string, array<int,string>> */
    public static function pilihanJabatan(): array
    {
        return Position::query()->where('is_active', true)->with('division')->orderBy('sort')->get()
            ->groupBy(fn (Position $p) => $p->scope === 'cabang' ? 'Jabatan cabang' : ($p->division?->name ?? 'Pimpinan'))
            ->map(fn ($g) => $g->mapWithKeys(fn (Position $p) => [$p->id => $p->name.' ('.$p->level.')'])->all())->all();
    }

    public static function atasanDari($jabatanId, $cabangId): string
    {
        $p = $jabatanId ? Position::query()->with('parent')->find($jabatanId) : null;
        if (! $p) {
            return '-';
        }
        if (! $p->parent) {
            return 'Tidak ada (jabatan tertinggi)';
        }
        $orang = $p->parent->pemegang($p->parent->scope === 'cabang' ? (int) $cabangId : null)->first()['orang'] ?? null;

        return $p->parent->name.($orang ? ' · '.$orang->name : ' · belum terisi');
    }

    public static function kartu($record): array
    {
        return [
            'avatar' => $record->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($record->photo) : \App\Filament\Support\AvatarInisial::svg($record->name),
            'judul' => $record->name,
            'sub' => trim(($record->position?->name ?? 'Belum ada jabatan').' · '.$record->branch?->name, ' ·'),
            'lencana' => [
                [$record->status, $record->status === 'Aktif' ? 'success' : 'gray'],
                [$record->work_type, 'gray'],
                $record->rangkap->count() ? ['+'.$record->rangkap->count().' rangkap', 'info'] : null,
            ],
            'meta' => [$record->code, $record->masaKerja() ? 'Masa kerja '.$record->masaKerja() : null],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['position', 'branch', 'rangkap']))
            ->columns([
                ImageColumn::make('photo')->label('')->disk('public')->circular()->imageSize(36)
                    ->defaultImageUrl(fn ($record) => \App\Filament\Support\AvatarInisial::svg($record->name)),
                TextColumn::make('name')->label('Nama')->searchable(['name', 'nickname', 'code'])->weight('bold')->description(fn ($record) => $record->code),
                TextColumn::make('position.name')->label('Jabatan')->wrap()
                    ->description(fn ($record) => $record->rangkap->count() ? 'Rangkap: '.$record->rangkap->pluck('name')->implode(', ') : null),
                TextColumn::make('branch.name')->label('Cabang'),
                TextColumn::make('work_type')->label('Jenis')->badge()->color('gray'),
                TextColumn::make('join_date')->label('Masuk')->date('j M Y')->sortable()->toggleable(),
                TextColumn::make('status')->label('Status')->badge()->color(fn ($state) => $state === 'Aktif' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('branch_id')->label('Cabang')->options(fn () => Branch::pilihan()),
                SelectFilter::make('status')->options(['Aktif' => 'Aktif', 'Keluar' => 'Keluar'])->default('Aktif'),
                SelectFilter::make('work_type')->label('Jenis kerja')->options(Employee::JENIS_KERJA),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('code')
            ->emptyStateHeading('Belum ada karyawan')->emptyStateDescription('Tambahkan karyawan, lalu pilih jabatan dan cabangnya.');
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'view' => Pages\ViewEmployee::route('/{record}'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}
