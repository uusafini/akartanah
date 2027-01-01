@extends('situs.layout')
@php
    $judul = 'Layanan Penataan Kebun, Pelatihan & Smart Garden';
    $deskripsi = 'Layanan AkarTanah: penataan balkon dan taman, pelatihan urban farming, instalasi smart garden dan penyiraman otomatis, serta program kebun persiapan pensiun. Konsultasi awal gratis via WhatsApp.';
@endphp
@section('isi')
    @include('situs.partials.layanan-isi')
@endsection
