<?php

namespace App\Filament\Pages;

use App\Models\Branch;
use App\Models\Position;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Bagan struktur organisasi dari data Jabatan & Karyawan; bisa dilihat per cabang. */
class StrukturOrganisasi extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?string $navigationLabel = 'Struktur organisasi';

    protected static ?string $title = 'Struktur organisasi';

    protected static ?string $slug = 'sdm/struktur';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.sdm.struktur';

    #[Url]
    public ?int $cabang = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('sdm.lihat');
    }

    public function mount(): void
    {
        $this->cabang ??= Branch::pusatId();
    }

    public function getSubheading(): ?string
    {
        return 'Tersusun otomatis dari menu Jabatan dan Karyawan. Satu orang bisa tampil di beberapa jabatan (rangkap).';
    }

    protected function getViewData(): array
    {
        $cab = Branch::query()->find($this->cabang) ?? Branch::query()->find(Branch::pusatId());
        $pusat = ! $cab || $cab->type === 'Pusat';
        $semua = Position::query()->where('is_active', true)->with('division')->orderBy('sort')->get();
        $anak = $semua->groupBy('parent_id');

        // Pusat: jabatan lingkup pusat. Cabang: pimpinan di atas, lalu jabatan lingkup cabang dengan pemegang di cabang itu.
        $cocok = fn (Position $p) => $pusat ? $p->scope === 'pusat' : ($p->scope === 'cabang' || $p->parent_id === null);
        $bangun = function (Position $p, int $dalam = 0) use (&$bangun, $anak, $cocok, $pusat, $cab) {
            $cabangPemegang = ($p->scope === 'cabang' && $cab) ? $cab->id : null;

            return [
                'jabatan' => $p,
                'pemegang' => $p->pemegang($cabangPemegang),
                'anak' => $dalam > 8 ? [] : collect($anak[$p->id] ?? [])->filter($cocok)->map(fn ($c) => $bangun($c, $dalam + 1))->values()->all(),
            ];
        };
        $akar = $semua->whereNull('parent_id')->map(fn ($p) => $bangun($p))->values()->all();

        $jumlah = fn ($nodes) => collect($nodes);
        $isi = 0;
        $kosong = 0;
        $hitung = function ($nodes) use (&$hitung, &$isi, &$kosong) {
            foreach ($nodes as $n) {
                $n['pemegang']->isEmpty() ? $kosong++ : $isi++;
                $hitung($n['anak']);
            }
        };
        $hitung($akar);

        return [
            'akar' => $akar,
            'daftarCabang' => Branch::query()->where('is_active', true)->orderBy('sort')->get(),
            'cabangAktif' => $cab,
            'terisi' => $isi,
            'kosong' => $kosong,
            'bolehUbah' => (bool) auth()->user()?->can('sdm.ubah'),
        ];
    }
}
