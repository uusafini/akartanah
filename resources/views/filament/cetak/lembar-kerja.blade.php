@php
    use App\Models\Item;
    $langkah = array_values(array_filter((array) $r?->steps, fn ($l) => filled($l['judul'] ?? null)));
    $skala = $r && (float) $r->output_qty > 0 ? (float) $p->target_qty / (float) $r->output_qty : 1;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lembar kerja {{ $p->number }}</title>
<link rel="stylesheet" href="{{ asset('css/admin-font.css') }}">
<style>
    @page { size: A4; margin: 14mm; }
    * { box-sizing: border-box; }
    body { font-family: "Plus Jakarta Sans", system-ui, sans-serif; color: #1F2A24; font-size: 12.5px; margin: 0; background: #F3F3EF; }
    .kertas { max-width: 210mm; margin: 16px auto; background: #fff; padding: 14mm; }
    header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #2D4F3E; padding-bottom: 10px; }
    header img { height: 34px; }
    h1 { font-size: 18px; margin: 6px 0 2px; }
    .kecil { color: #59645D; font-size: 11.5px; }
    .info { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px 14px; margin: 12px 0 4px; }
    .info div { border: 1px solid #E6E4DA; border-radius: 8px; padding: 6px 8px; }
    .info b { display: block; font-size: 13px; }
    h2 { font-size: 13.5px; margin: 16px 0 6px; color: #2D4F3E; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #D9D6CB; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background: #F1F5EE; font-size: 11.5px; }
    td.angka { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .kotak { width: 22px; text-align: center; }
    .kotak span { display: inline-block; width: 14px; height: 14px; border: 1.5px solid #1F2A24; border-radius: 3px; }
    .cek { display: inline-block; margin-left: 6px; padding: 1px 6px; border-radius: 999px; background: #FDF0CD; color: #7A5410; font-size: 10.5px; font-weight: 700; }
    .isi { min-height: 22px; }
    .ttd { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 22px; }
    .ttd div { border-top: 1px solid #1F2A24; padding-top: 4px; text-align: center; font-size: 11.5px; margin-top: 40px; }
    .alat { max-width: 210mm; margin: 12px auto 0; display: flex; justify-content: flex-end; gap: 8px; }
    .alat button { font: inherit; padding: 8px 14px; border-radius: 10px; border: 0; background: #2D4F3E; color: #fff; cursor: pointer; }
    @media print { body { background: #fff; } .kertas { margin: 0; padding: 0; max-width: none; } .alat { display: none; } }
</style>
</head>
<body>
<div class="alat"><button type="button" onclick="window.print()">Cetak</button></div>
<div class="kertas">
    <header>
        <div>
            <img src="{{ asset('img/situs/ad9a012b4687.webp') }}" alt="AkarTanah">
            <h1>Lembar kerja produksi</h1>
            <div class="kecil">{{ $p->item?->name }} · resep {{ $r?->name }}</div>
        </div>
        <div style="text-align:right">
            <div class="kecil">Nomor</div><b style="font-size:15px">{{ $p->number }}</b>
            @if ($p->batch)<div class="kecil" style="margin-top:4px">Batch <b>{{ $p->batch->code }}</b></div>@endif
        </div>
    </header>

    <div class="info">
        <div><span class="kecil">Tanggal</span><b>{{ $p->produced_on?->translatedFormat('j F Y') }}</b></div>
        <div><span class="kecil">Target hasil</span><b>{{ Item::angka($p->target_qty) }} {{ $p->item?->unit }}</b></div>
        <div><span class="kecil">Gudang</span><b>{{ $p->warehouse?->name }}</b></div>
        <div><span class="kecil">Perkiraan waktu</span><b>{{ $r?->duration_minutes ? round($r->duration_minutes * $skala).' menit' : '-' }}</b></div>
    </div>

    <h2>Bahan dan komponen</h2>
    <table>
        <thead><tr><th class="kotak"></th><th>Barang</th><th>Komposisi</th><th style="text-align:right">Kebutuhan</th><th style="width:22%">Terpakai nyata</th></tr></thead>
        <tbody>
        @foreach ($p->components as $k)
            @php($rk = $r?->components->firstWhere('item_id', $k->item_id))
            <tr>
                <td class="kotak"><span></span></td>
                <td>{{ $k->item?->name }} <span class="kecil">{{ $k->item?->code }}</span></td>
                <td>{{ $rk?->role === 'bahan' ? Item::angka($rk->percent).'%' : ($rk?->per_unit ? Item::angka($rk->per_unit).' '.$k->item?->unit.' / unit' : '') }}{{ $rk && (float) $rk->loss_pct > 0 ? ' · susut '.Item::angka($rk->loss_pct).'%' : '' }}</td>
                <td class="angka"><b>{{ Item::angka($k->planned_qty, 2) }} {{ $k->item?->unit }}</b></td>
                <td></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h2>Langkah kerja</h2>
    @if ($langkah)
        <table>
            <thead><tr><th class="kotak">✓</th><th style="width:26px">No</th><th>Langkah</th><th style="width:70px">Waktu</th><th style="width:18%">Paraf / catatan</th></tr></thead>
            <tbody>
            @foreach ($langkah as $i => $l)
                <tr>
                    <td class="kotak"><span></span></td>
                    <td>{{ $i + 1 }}</td>
                    <td><b>{{ $l['judul'] }}</b>@if (! empty($l['cek']))<span class="cek">Titik cek mutu</span>@endif
                        @if (filled($l['instruksi'] ?? null))<div class="kecil" style="margin-top:2px;color:#3D4440">{!! nl2br(e($l['instruksi'])) !!}</div>@endif</td>
                    <td>{{ filled($l['menit'] ?? null) ? $l['menit'].' mnt' : '' }}</td>
                    <td></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @else
        <p class="kecil">Resep ini belum punya langkah kerja.</p>
    @endif

    @if (filled($r?->quality_check))
        <h2>Standar hasil</h2>
        <p>{!! nl2br(e($r->quality_check)) !!}</p>
    @endif
    @if (filled($r?->notes))
        <h2>Catatan keselamatan</h2>
        <p>{!! nl2br(e($r->notes)) !!}</p>
    @endif

    <h2>Hasil</h2>
    <table>
        <tr><th style="width:30%">Hasil nyata</th><td class="isi"></td><th style="width:20%">Jam selesai</th><td class="isi"></td></tr>
        <tr><th>Catatan masalah</th><td colspan="3" class="isi" style="height:46px"></td></tr>
    </table>

    <div class="ttd"><div>Operator</div><div>Pemeriksa mutu</div><div>Penanggung jawab</div></div>
</div>
</body>
</html>
