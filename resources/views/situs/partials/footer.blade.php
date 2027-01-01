@php
    use App\Support\Situs;
    $halamanKaki = \Illuminate\Support\Facades\Cache::remember('situs:halaman-kaki', 300, fn () => \App\Models\Page::query()->where('status', 'Terbit')->where('show_in_footer', true)->orderBy('id')->get(['slug', 'title'])->toArray());
@endphp
<footer class="pt-6 pb-2 text-center space-y-0.5 px-4">
    @unless ($tanpaMedsos ?? false)
        @include('situs.partials.medsos', ['gaya' => 'kaki'])
    @endunless
    <a href="{{ route('beranda') }}" class="text-[12px] font-semibold text-[#2D4F3E] hover:underline at-hitb">{{ Situs::cfg('domain', 'www.akartanah.com') }}</a>
    <a href="{{ route('pesanan.cek') }}" class="text-[12px] font-medium text-[#5C635E] hover:text-[#2D4F3E] underline underline-offset-2 block">Cek status pesanan</a>
    <span class="text-[12px] text-[#5C635E] block">{{ str_replace('{tahun}', now()->year, Situs::cfg('footer', '© {tahun} AkarTanah')) }}</span>
    @if (! empty($halamanKaki))
        <nav aria-label="Informasi legal" class="pt-1.5 flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-[12px]">
            @foreach ($halamanKaki as $h)
                @if (! $loop->first)<span aria-hidden="true" class="text-[#D6CDBC]">•</span>@endif
                <a href="{{ route('halaman', $h['slug']) }}" class="font-medium text-[#5C635E] hover:text-[#2D4F3E] underline-offset-2 hover:underline at-hitb">{{ $h['title'] }}</a>
            @endforeach
        </nav>
    @endif
</footer>
