<?php

namespace App\Filament\Support;

use App\Support\SeoOtomatis as S;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * Bagian formulir "SEO & terbit" yang terisi otomatis dari judul dan ringkasan.
 * Kolom hanya diperbarui otomatis selama belum diubah sendiri; tombol "Isi ulang otomatis" mengembalikannya.
 */
class BagianSeo
{
    /**
     * @param  string  $awalanUrl  mis. 'panduan', 'kabar', 'halaman'
     * @param  list<string>  $sumber  kolom sumber deskripsi, urut prioritas (mis. ['excerpt', 'summary'])
     * @param  string|null  $tanggal  kolom tanggal terbit (null bila tidak ada di bagian ini)
     */
    public static function kolom(string $awalanUrl, array $sumber, ?string $tanggal = 'published_at'): array
    {
        return array_values(array_filter([
            TextInput::make('seo_title')->label('Judul SEO')->maxLength(70)->live(onBlur: true)
                ->helperText(fn (Get $get) => static::hitung($get('seo_title'), S::PANJANG_JUDUL, 'Terisi otomatis dari judul.')),
            TextInput::make('focus_keyword')->label('Kata kunci utama')->live(onBlur: true)
                ->helperText('Terisi otomatis dari judul; ganti dengan kata yang biasa dicari pembeli.'),
            Textarea::make('seo_description')->label('Deskripsi SEO')->maxLength(320)->rows(3)->columnSpanFull()->live(onBlur: true)
                ->helperText(fn (Get $get) => static::hitung($get('seo_description'), S::PANJANG_DESKRIPSI, 'Terisi otomatis dari ringkasan.')),
            $tanggal ? DatePicker::make($tanggal)->label('Tanggal terbit')->native(false)
                ->helperText('Terisi otomatis hari ini saat status diubah menjadi Terbit.') : null,
            Actions::make([
                Action::make('isiUlangSeo')->label('Isi ulang otomatis')->icon(Heroicon::OutlinedSparkles)->color('gray')->size('sm')
                    ->action(function (Get $get, Set $set) use ($sumber) {
                        $set('seo_title', S::judul($get('title')));
                        $set('focus_keyword', S::kataKunci($get('title')));
                        $set('seo_description', S::deskripsi(...array_map(fn ($k) => $get($k), $sumber)));
                    }),
            ])->columnSpanFull()->hiddenOn('view'),
            Placeholder::make('pratinjau_google')->label('Pratinjau di Google')->columnSpanFull()
                ->content(fn (Get $get) => static::pratinjau($get, $awalanUrl, $sumber)),
        ]));
    }

    /** Dipanggil saat judul berubah: alamat (hanya saat membuat / bila kosong), judul SEO & kata kunci ikut selama belum diubah sendiri. */
    public static function ikutiJudul(Get $get, Set $set, ?string $baru, ?string $lama, string $operation): void
    {
        if ($operation === 'create' || ! $get('slug') || $get('slug') === S::alamat($lama)) {
            if ($operation === 'create' || ! $get('slug')) {
                $set('slug', S::alamat($baru));
            }
        }
        if (! $get('seo_title') || $get('seo_title') === S::judul($lama)) {
            $set('seo_title', S::judul($baru));
        }
        if (! $get('focus_keyword') || $get('focus_keyword') === S::kataKunci($lama)) {
            $set('focus_keyword', S::kataKunci($baru));
        }
    }

    /** Dipanggil saat kolom sumber deskripsi berubah. */
    public static function ikutiIsi(Get $get, Set $set, array $sumber, string $kolom, mixed $lama): void
    {
        $nilaiLama = array_map(fn ($k) => $k === $kolom ? $lama : $get($k), $sumber);
        $desk = $get('seo_description');
        if (! $desk || $desk === S::deskripsi(...$nilaiLama)) {
            $set('seo_description', S::deskripsi(...array_map(fn ($k) => $get($k), $sumber)));
        }
    }

    /** Saat status menjadi Terbit dan tanggal terbit kosong: isi hari ini. */
    public static function ikutiStatus(Get $get, Set $set, ?string $status, string $tanggal = 'published_at'): void
    {
        if ($status === 'Terbit' && ! $get($tanggal)) {
            $set($tanggal, today()->toDateString());
        }
    }

    private static function hitung(?string $teks, int $maks, string $catatan): HtmlString
    {
        $n = mb_strlen((string) $teks);
        $warna = $n === 0 ? 'inherit' : ($n > $maks ? '#b42318' : '#2E6B2A');

        return new HtmlString('<span style="color:'.$warna.';font-weight:600">'.$n.'/'.$maks.' karakter</span> · '.e($catatan)
            .($n > $maks ? ' <span style="color:#b42318">Terlalu panjang, akan terpotong di Google.</span>' : ''));
    }

    private static function pratinjau(Get $get, string $awalanUrl, array $sumber): HtmlString
    {
        $nama = \App\Support\Situs::cfg('nama', 'AkarTanah');
        $judul = $get('seo_title') ?: S::judul($get('title'));
        $judul = $judul ? (str_contains($judul, $nama) ? $judul : $judul.' · '.$nama) : $nama;
        $desk = $get('seo_description') ?: S::deskripsi(...array_map(fn ($k) => $get($k), $sumber));
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'akartanah.com';

        return new HtmlString('<div class="at-serp"><div class="at-serp-url">'.e($host).' › '.e($awalanUrl).' › '.e($get('slug') ?: '…').'</div>'
            .'<div class="at-serp-judul">'.e(S::potong($judul, 65)).'</div>'
            .'<div class="at-serp-desk">'.e($desk ? S::potong($desk, 160) : 'Isi ringkasan agar deskripsi terisi otomatis.').'</div></div>');
    }
}
