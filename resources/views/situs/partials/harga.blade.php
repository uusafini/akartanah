@php [$utama, $sisa] = \App\Support\Situs::pecahHarga($n); @endphp
<span class="at-pt" aria-label="{{ \App\Support\Situs::rupiah($n) }}"><span class="at-pt-cur" aria-hidden="true">Rp</span><span class="at-pt-main" aria-hidden="true">{{ $utama }}</span>@if ($sisa !== '')<span class="at-pt-sub" aria-hidden="true">{{ $sisa }}</span>@endif</span>
