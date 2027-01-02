{{-- Akun media sosial resmi dari Pengaturan › Medsos. $gaya: 'kaki' (ikon kecil di footer) atau 'kartu' (daftar di halaman kontak). --}}
@php $akun = \App\Models\SocialAccount::untukSitus(); $gaya ??= 'kaki'; @endphp
@if (! empty($akun))
    @if ($gaya === 'kaki')
        <nav aria-label="Media sosial AkarTanah" class="at-ms-kaki">
            @foreach ($akun as $a)
                <a href="{{ $a['url'] }}" target="_blank" rel="noopener me" class="at-ms-ikon at-ms-logo at-hitb"
                   aria-label="AkarTanah di {{ $a['nama'] }}{{ $a['username'] ? ' ('.$a['username'].')' : '' }}" title="{{ $a['nama'] }}"><img src="{{ $a['logo'] }}" alt="" width="34" height="34" loading="lazy" decoding="async"></a>
            @endforeach
        </nav>
    @else
        <section aria-label="Media sosial" class="space-y-3" data-pf="b">
            <h2 class="text-[18px] font-bold text-[#242926]">Ikuti kami</h2>
            <div class="rounded-[22px] bg-[#FFFFFF] border border-[#E4DDCF] px-4 divide-y divide-[#EEE8DC]">
                @foreach ($akun as $a)
                    <a href="{{ $a['url'] }}" target="_blank" rel="noopener me" class="at-ms-baris group">
                        <span aria-hidden="true" class="at-ms-ikon at-ms-logo"><img src="{{ $a['logo'] }}" alt="" width="36" height="36" loading="lazy" decoding="async"></span>
                        <span class="flex-1 min-w-0">
                            <span class="text-[11px] uppercase tracking-[0.08em] font-semibold text-[#646B66] block">{{ $a['nama'] }}</span>
                            <span class="text-[14px] font-medium text-[#242926] block truncate group-hover:text-[#2D4F3E]">{{ $a['username'] ?: ($a['label'] ?: preg_replace('#^https?://(www\.)?#', '', $a['url'])) }}</span>
                        </span>
                        <svg aria-hidden="true" class="w-4 h-4 text-[#C9C2B3] shrink-0 group-hover:text-[#2D4F3E]" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endif
