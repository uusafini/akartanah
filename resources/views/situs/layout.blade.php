@php
    use App\Support\Situs;
    $namaSitus = Situs::cfg('nama', 'AkarTanah');
    $judulPenuh = isset($judul) && $judul ? (str_contains($judul, $namaSitus) ? $judul : $judul.' · '.$namaSitus) : $namaSitus.' — Media Tanam & Perlengkapan Urban Farming';
    $deskripsi = $deskripsi ?? 'Cocopeat washed, media tanam, pupuk, pot, dan perlengkapan berkebun kota dari Ciamis. Dengan panduan menanam yang mudah diikuti.';
    $kanonik = $kanonik ?? url()->current();
    $gambarOg = $gambarOg ?? asset('img/situs/og-akartanah.jpg');
    $aktif = $aktif ?? null;
@endphp
<!DOCTYPE html>
<html lang="id" data-wa="{{ preg_replace('/\D/', '', (string) Situs::cfg('whatsapp')) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $judulPenuh }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($deskripsi), 160, '…') }}">
    <link rel="canonical" href="{{ $kanonik }}">
    @if (! \App\Support\Situs::bolehDiindeks())
        <meta name="robots" content="noindex, nofollow">
    @elseif (! empty($noindex))
        <meta name="robots" content="noindex, follow">
    @endif
    <meta name="theme-color" content="#1E3D22">
    <meta property="og:site_name" content="{{ $namaSitus }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogTipe ?? 'website' }}">
    <meta property="og:title" content="{{ $judul ?? $judulPenuh }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($deskripsi), 200, '…') }}">
    <meta property="og:url" content="{{ $kanonik }}">
    <meta property="og:image" content="{{ $gambarOg }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('img/situs/ikon-192.png') }}" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('img/situs/ikon-192.png') }}">
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/situs.css') }}?v={{ @filemtime(public_path('css/situs.css')) }}">
    @stack('head')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $namaSitus,
        'url' => url('/'),
        'logo' => asset('img/situs/ikon-192.png'),
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Ciamis', 'addressRegion' => 'Jawa Barat', 'addressCountry' => 'ID', 'streetAddress' => Situs::cfg('alamat')],
        'contactPoint' => ['@type' => 'ContactPoint', 'telephone' => '+'.preg_replace('/\D/', '', (string) Situs::cfg('whatsapp')), 'contactType' => 'customer service', 'availableLanguage' => 'id'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('jsonld')
</head>
<body>
<div class="min-h-screen w-full bg-[#132616] text-[#242926] font-sans antialiased flex justify-center sm:py-4 overflow-x-clip">
    <div class="w-full max-w-[480px] mx-auto min-h-screen sm:min-h-[calc(100vh-2rem)] bg-[#F6F4EE] shadow-2xl border-x border-[#E4DDCF] sm:rounded-[34px] relative flex flex-col overflow-x-clip box-border">
        <div aria-hidden="true" class="hidden sm:block fixed top-4 bottom-4 left-1/2 -translate-x-1/2 w-full max-w-[480px] rounded-[34px] z-[60] pointer-events-none shadow-[0_0_0_100vmax_#132616]"></div>
        @hasSection('penuh')
            {{-- Halaman tanpa header/navigasi bawah, mis. detail produk --}}
            @yield('penuh')
        @else
            @include('situs.partials.header')
            <main id="isi" class="flex-1 w-full min-w-0 overflow-x-clip pt-[64px] pb-[92px] bg-[#F6F4EE] text-[#242926] box-border">
                @yield('isi')
                @include('situs.partials.footer')
            </main>
            @include('situs.partials.navigasi')
        @endif
    </div>
</div>
@include('situs.partials.bagikan')
@php($popupPromo = empty($tanpaPopup) ? \App\Support\PopupPromo::untukHalaman() : null)
@if ($popupPromo)
<script type="application/json" id="data-popup-promo">@json($popupPromo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)</script>
@endif
<script src="{{ asset('js/situs.js') }}?v={{ @filemtime(public_path('js/situs.js')) }}" defer></script>
</body>
</html>
