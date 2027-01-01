{{-- Logo AkarTanah di atas menu kiri: logo lengkap saat menu terbuka, ikon saat diciutkan --}}
<a href="{{ \Filament\Facades\Filament::getUrl() }}" wire:navigate class="at-logo" aria-label="AkarTanah, ke Ringkasan" x-data>
    <img src="{{ asset('img/situs/ad9a012b4687.webp') }}" alt="AkarTanah" class="penuh" x-show="$store.sidebar.isOpen || $store.sidebar.isMobile">
    <img src="{{ asset('img/situs/0c126dc78617.webp') }}" alt="AkarTanah" class="ikon" x-show="! ($store.sidebar.isOpen || $store.sidebar.isMobile)" x-cloak>
</a>
