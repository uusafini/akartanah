{{-- Disembunyikan saat sidebar diciutkan agar tidak terpotong --}}
<div class="at-sapaan" x-data x-show="$store.sidebar.isOpen || $store.sidebar.isMobile" x-cloak>Halo, {{ \Illuminate\Support\Str::of(auth()->user()?->name)->before(' ') }}</div>
