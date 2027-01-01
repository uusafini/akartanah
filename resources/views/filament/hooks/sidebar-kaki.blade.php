@php
    $baru = \App\Models\Customer::query()->where('created_at', '>=', now()->subDays(30))->count();
@endphp
@if (auth()->user()?->can('pelanggan.lihat'))
    <div class="at-sidebar-kaki">
        <div class="at-sidebar-angka">{{ $baru }}</div>
        <p>Pelanggan baru dalam 30 hari terakhir</p>
        <a href="{{ \App\Filament\Resources\Customers\CustomerResource::getUrl() }}" class="at-tombol-putih">Lihat pelanggan</a>
    </div>
@endif
