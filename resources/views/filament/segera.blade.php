<x-filament-panels::page>
    <div class="ats">
        <div class="ats-ikon" aria-hidden="true">@if ($ikon) <x-filament::icon :icon="$ikon" /> @endif</div>
        <span class="ats-label">Dalam pengembangan</span>
        <h2>{{ $this->getTitle() }}</h2>
        <p class="ats-guna">{{ $guna }}</p>
        @if (! empty($rencana))
            <div class="ats-rencana">
                <h3>Rencana isi modul</h3>
                <ul>@foreach ($rencana as $r)<li>{{ $r }}</li>@endforeach</ul>
            </div>
        @endif
        <p class="ats-ket">Menu ini sudah disiapkan di susunan {{ $grup }}. Fiturnya akan aktif setelah modulnya selesai dibangun.</p>
        <a href="{{ \Filament\Pages\Dashboard::getUrl() }}" wire:navigate class="ats-tombol">Kembali ke Ringkasan</a>
    </div>
</x-filament-panels::page>
