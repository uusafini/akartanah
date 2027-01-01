@php($r = $getRecord())
@if ($r)
<div class="at-pratinjau">
    <p class="at-pratinjau-label">Kartu di website</p>
    <div class="at-pratinjau-kartu">
        <div class="at-pratinjau-foto at-pratinjau-lebar">
            @if ($r->image)<img src="{{ \App\Support\Gambar::kecil($r->image, 480) }}" alt="">@endif
        </div>
        <div class="at-pratinjau-isi">
            <small>{{ $r->pillar }}</small>
            <b>{{ $r->title }}</b>
            @if ($r->excerpt)<span class="at-pratinjau-ringkas">{{ \Illuminate\Support\Str::limit($r->excerpt, 110) }}</span>@endif
        </div>
    </div>
    <dl class="at-pratinjau-data">
        <div><dt>Status</dt><dd><span class="atd-lencana atd-lencana-{{ \App\Filament\Support\Warna::status($r->status) }}">{{ $r->status }}</span></dd></div>
        <div><dt>Terbit</dt><dd>{{ $r->published_at?->translatedFormat('j M Y') ?? 'Belum' }}</dd></div>
        <div><dt>Diubah</dt><dd>{{ $r->updated_at?->diffForHumans() }}</dd></div>
    </dl>
    @if ($r->status === 'Terbit')
        <a href="{{ route('panduan.show', $r->slug) }}" target="_blank" rel="noopener" class="at-pratinjau-tautan">Lihat di website</a>
    @endif
</div>
@endif
