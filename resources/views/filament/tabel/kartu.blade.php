{{-- Tampilan Kartu untuk halaman daftar. Isi tiap kartu dari Resource::kartu($record). --}}
@php($siapkan($records))
<div class="atd-kartu-grid atd-kol-{{ $kolom ?? 4 }}" role="list">
    @foreach ($records as $record)
        @php($k = $kartu($record))
        @php($tautan = $url($record))
        <article class="atd-kartu" role="listitem" wire:key="kartu-{{ $record->getKey() }}">
            @if (array_key_exists('gambar', $k))
                <div class="atd-kartu-media" style="aspect-ratio: {{ $k['rasio'] ?? '4/3' }}">
                    @if ($k['gambar'])
                        <img src="{{ $k['gambar'] }}" alt="" loading="lazy" decoding="async">
                    @else
                        <span class="atd-kartu-kosong" aria-hidden="true">{{ mb_strtoupper(mb_substr($k['judul'] ?? '?', 0, 1)) }}</span>
                    @endif
                    @if (! empty($k['badge']))
                        <span class="atd-lencana atd-lencana-{{ $k['badge'][1] ?? 'gray' }} atd-kartu-badge">{{ $k['badge'][0] }}</span>
                    @endif
                </div>
            @endif
            <div class="atd-kartu-isi">
                @if (! empty($k['avatar']))
                    <div class="atd-kartu-orang">
                        <img src="{{ $k['avatar'] }}" alt="" class="atd-kartu-avatar" loading="lazy">
                        <div class="min-w-0">
                            <h3 class="atd-kartu-judul">@if ($tautan)<a href="{{ $tautan }}" wire:navigate class="atd-kartu-tautan">{{ $k['judul'] }}</a>@else{{ $k['judul'] }}@endif</h3>
                            @if (! empty($k['sub']))<p class="atd-kartu-sub">{{ $k['sub'] }}</p>@endif
                        </div>
                    </div>
                @else
                    @if (! empty($k['atas']))<p class="atd-kartu-atas">{{ $k['atas'] }}</p>@endif
                    <h3 class="atd-kartu-judul">@if ($tautan)<a href="{{ $tautan }}" wire:navigate class="atd-kartu-tautan">{{ $k['judul'] }}</a>@else{{ $k['judul'] }}@endif</h3>
                    @if (! empty($k['sub']))<p class="atd-kartu-sub">{{ $k['sub'] }}</p>@endif
                @endif

                @if (! empty($k['kutipan']))<p class="atd-kartu-kutipan">“{{ $k['kutipan'] }}”</p>@endif

                @if (! empty($k['angka']))<p class="atd-kartu-angka">{{ $k['angka'] }}</p>@endif

                @if (! empty($k['bilah']))
                    <div class="atd-kartu-bilah" title="{{ $k['bilah']['label'] ?? '' }}">
                        <span class="atd-bilah-{{ $k['bilah']['warna'] ?? 'gray' }}" style="width: {{ max(3, min(100, (int) ($k['bilah']['persen'] ?? 0))) }}%"></span>
                    </div>
                @endif

                @if (! empty($k['meta']) || (! array_key_exists('gambar', $k) && ! empty($k['badge'])) || array_filter((array) ($k['lencana'] ?? [])))
                    <div class="atd-kartu-meta">
                        @if (! array_key_exists('gambar', $k) && ! empty($k['badge']))
                            <span class="atd-lencana atd-lencana-{{ $k['badge'][1] ?? 'gray' }}">{{ $k['badge'][0] }}</span>
                        @endif
                        @foreach (array_filter((array) ($k['lencana'] ?? [])) as $l)
                            <span class="atd-lencana atd-lencana-{{ $l[1] ?? 'gray' }}">{{ $l[0] }}</span>
                        @endforeach
                        @foreach (array_filter((array) ($k['meta'] ?? [])) as $m)
                            <span class="atd-kartu-metaitem">{{ $m }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </article>
    @endforeach
</div>
