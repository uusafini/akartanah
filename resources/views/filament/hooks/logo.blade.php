{{-- Logo AkarTanah di atas menu kiri. Diklik = ciutkan / buka menu (di HP: tutup menu).
     Menu terbuka: lambang + tulisan; menu diciutkan: lambang saja. --}}
<button type="button" class="at-logo" x-data
    x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
    x-bind:aria-label="$store.sidebar.isOpen ? 'Ciutkan menu' : 'Buka menu'"
    x-bind:aria-expanded="$store.sidebar.isOpen ? 'true' : 'false'"
    x-bind:title="$store.sidebar.isOpen ? 'Ciutkan menu' : 'Buka menu'">
    <img src="{{ asset('img/situs/ad9a012b4687.webp') }}" alt="AkarTanah" class="penuh" width="600" height="206"
        x-show="$store.sidebar.isOpen || $store.sidebar.isMobile">
    <img src="{{ asset('img/situs/0c126dc78617.webp') }}" alt="AkarTanah" class="ikon" width="144" height="144"
        x-show="! ($store.sidebar.isOpen || $store.sidebar.isMobile)" x-cloak>
</button>
