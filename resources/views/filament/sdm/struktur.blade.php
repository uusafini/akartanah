@use('App\Filament\Resources\Employees\EmployeeResource')
@use('App\Filament\Resources\Positions\PositionResource')
<x-filament-panels::page>
    <div class="ats-alat">
        <div class="atk-tab" role="tablist" aria-label="Pilih cabang">
            @foreach ($daftarCabang as $c)
                <button type="button" role="tab" wire:click="$set('cabang', {{ $c->id }})" @class(['aktif' => $cabangAktif?->id === $c->id]) aria-selected="{{ $cabangAktif?->id === $c->id ? 'true' : 'false' }}">
                    @svg($c->type === 'Pusat' ? 'heroicon-o-building-office-2' : 'heroicon-o-building-storefront', 'atk-tab-ikon') {{ $c->name }}
                </button>
            @endforeach
        </div>
        <p class="ats-ringkas"><b>{{ $terisi }}</b> jabatan terisi · <b>{{ $kosong }}</b> belum terisi</p>
    </div>

    @php
        $simpul = function ($n) use (&$simpul, $bolehUbah) {
            $j = $n['jabatan'];
            $html = '<li class="ats-node"><div class="ats-kartu ats-'.strtolower($j->level).($n['pemegang']->isEmpty() ? ' ats-kosong' : '').'">';
            $html .= '<div class="ats-kepala"><span class="ats-jenjang">'.e($j->level).'</span>'
                .($bolehUbah ? '<a href="'.e(PositionResource::getUrl('view', ['record' => $j])).'" wire:navigate class="ats-nama">'.e($j->name).'</a>' : '<span class="ats-nama">'.e($j->name).'</span>')
                .'</div>';
            if ($j->division) {
                $html .= '<div class="ats-divisi">'.e($j->division->name).'</div>';
            }
            if ($n['pemegang']->isEmpty()) {
                $html .= '<div class="ats-orang ats-orang-kosong">Belum terisi</div>';
            } else {
                foreach ($n['pemegang'] as $p) {
                    $o = $p['orang'];
                    $html .= '<a class="ats-orang" href="'.e(EmployeeResource::getUrl('view', ['record' => $o])).'" wire:navigate>'
                        .'<img src="'.e($o->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($o->photo) : \App\Filament\Support\AvatarInisial::svg($o->name)).'" alt="" width="26" height="26">'
                        .'<span>'.e($o->name).'</span>'.($p['rangkap'] ? '<em>rangkap</em>' : '').'</a>';
                }
            }
            $html .= '</div>';
            if ($n['anak']) {
                $html .= '<ul>'.collect($n['anak'])->map($simpul)->implode('').'</ul>';
            }

            return $html.'</li>';
        };
    @endphp

    <section class="atr-kotak ats-bagan" aria-label="Bagan struktur {{ $cabangAktif?->name }}">
        @if (empty($akar))
            <p class="atr-kosong">Belum ada jabatan. Tambahkan di menu Jabatan.</p>
        @else
            <ul class="ats-pohon">{!! collect($akar)->map($simpul)->implode('') !!}</ul>
        @endif
    </section>

    @if ($cabangAktif && $cabangAktif->type !== 'Pusat')
        <p class="at-hpp-ket">Bagan cabang menampilkan jabatan bertanda "tiap cabang" dengan karyawan yang ditempatkan di {{ $cabangAktif->name }}. Kepala cabang: {{ $cabangAktif->head?->name ?? 'belum ditunjuk (dipegang Direktur)' }}.</p>
    @endif
</x-filament-panels::page>
