@php
    $r = $getRecord();
    $harga = $r?->variants()->where('is_active', true)->min('price');
@endphp
@if ($r)
<div class="at-pratinjau">
    <p class="at-pratinjau-label">Kartu di website</p>
    <div class="at-pratinjau-kartu">
        <div class="at-pratinjau-foto">
            @if ($r->image)<img src="{{ \App\Support\Gambar::kecil($r->image, 480) }}" alt="">@endif
        </div>
        <div class="at-pratinjau-isi">
            <small>{{ $r->category?->name }}</small>
            <b>{{ $r->name }}</b>
            <span>{{ $harga !== null ? 'Rp '.number_format((int) $harga, 0, ',', '.') : 'Harga belum diisi' }}</span>
        </div>
    </div>
    <dl class="at-pratinjau-data">
        <div><dt>Status</dt><dd><span class="atd-lencana atd-lencana-{{ \App\Filament\Support\Warna::status($r->status) }}">{{ $r->status }}</span></dd></div>
        <div><dt>Varian aktif</dt><dd>{{ $r->variants()->where('is_active', true)->count() }}</dd></div>
        <div><dt>Diubah</dt><dd>{{ $r->updated_at?->diffForHumans() }}</dd></div>
    </dl>
    @if (in_array($r->status, ['Aktif', 'Uji pasar'], true))
        <a href="{{ route('produk', $r->slug) }}" target="_blank" rel="noopener" class="at-pratinjau-tautan">Lihat di website</a>
    @endif
</div>
@endif
