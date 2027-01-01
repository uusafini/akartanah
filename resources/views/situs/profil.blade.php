@extends('situs.layout')
@php
    $judul = 'Profil AkarTanah';
    $deskripsi = 'AkarTanah dari Cisaga, Ciamis: cerita, tim, cara kami menjaga mutu media tanam sabut kelapa, serta kontak, lokasi, pembayaran, dan pengiriman.';
    $jumlahKabar = \App\Models\News::query()->where('status', 'Terbit')->count();
    $kabarTerbaru = \App\Models\News::query()->where('status', 'Terbit')->latest('date')->first();
@endphp
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Store',
    'name' => 'AkarTanah',
    'url' => url('/'),
    'image' => asset('img/situs/og-akartanah.jpg'),
    'telephone' => '+'.preg_replace('/\D/', '', (string) \App\Support\Situs::cfg('whatsapp')),
    'email' => 'sales@akartanah.com',
    'sameAs' => array_values(array_column(\App\Models\SocialAccount::untukSitus(), 'url')) ?: null,
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Jl. Kebon Jati, Dusun Babakan Ciminyak, Desa Karyamulya', 'addressLocality' => 'Cisaga, Ciamis', 'addressRegion' => 'Jawa Barat', 'postalCode' => '46386', 'addressCountry' => 'ID'],
], fn ($v) => $v !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
@section('isi')
    @include('situs.partials.profil-isi')
@endsection
