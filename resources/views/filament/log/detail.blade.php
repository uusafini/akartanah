@php
    use App\Support\Aktivitas;
    use App\Models\ActivityLog;
    $r = $getRecord();
    $tautan = \App\Filament\Resources\ActivityLogs\ActivityLogResource::tautanData($r);
    $uang = fn ($k) => (bool) preg_match('/price|harga|cost|total|subtotal|amount|paid|shipping|tax|discount|hpp|saldo|overhead|rate|upah/i', $k);
    $tampil = function ($k, $v) use ($uang) {
        if ($v === null || $v === '') return '—';
        if ($uang($k) && is_numeric($v)) return 'Rp '.number_format((float) $v, 0, ',', '.');
        return $v;
    };
@endphp
<div class="atr">
    <dl class="atb-info">
        <dt>Waktu</dt><dd>{{ $r->created_at->translatedFormat('l, j F Y · H:i:s') }}</dd>
        <dt>Pengguna</dt><dd>{{ $r->user_name ?? 'Tidak dikenal' }}{{ $r->user_role ? ' · '.$r->user_role : '' }}</dd>
        <dt>Aksi</dt><dd>{{ ActivityLog::AKSI[$r->event] ?? $r->event }}{{ $r->module ? ' · '.$r->module : '' }}</dd>
        @if ($r->subject_label)<dt>Data</dt><dd>@if ($tautan)<a href="{{ $tautan }}" class="atb-tautan" wire:navigate>{{ $r->subject_label }}</a>@else{{ $r->subject_label }}@endif</dd>@endif
        @if ($r->description)<dt>Keterangan</dt><dd>{{ $r->description }}</dd>@endif
        <dt>Alamat IP</dt><dd>{{ $r->ip ?? '—' }}</dd>
        @if ($r->user_agent)<dt>Perangkat</dt><dd title="{{ $r->user_agent }}">{{ Aktivitas::perangkat($r->user_agent) }}</dd>@endif
    </dl>

    @if (! empty($r->changes))
        <section>
            <h3 style="font-size:14.5px;font-weight:700;margin:6px 0 8px">{{ $r->event === 'ubah' ? 'Perubahan' : ($r->event === 'hapus' ? 'Data yang dihapus' : 'Rincian') }}</h3>
            <table class="atr-tabel">
                <thead><tr><th>Kolom</th>@if ($r->event === 'ubah')<th>Sebelum</th>@endif<th>{{ $r->event === 'ubah' ? 'Sesudah' : 'Nilai' }}</th></tr></thead>
                <tbody>
                @foreach ($r->changes as $k => [$lama, $baru])
                    <tr>
                        <td><b>{{ Aktivitas::labelKolom($k) }}</b></td>
                        @if ($r->event === 'ubah')<td style="color:#B0413E;word-break:break-word">{{ $tampil($k, $lama) }}</td>@endif
                        <td style="@if ($r->event === 'ubah') color:#2E7D32; @endif word-break:break-word">{{ $tampil($k, $r->event === 'hapus' ? $lama : $baru) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endif
</div>
