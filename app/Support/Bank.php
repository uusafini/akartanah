<?php

namespace App\Support;

/**
 * Daftar bank di Indonesia untuk isian rekening. Ikon berupa gambar bank umum berwarna khas tiap bank
 * (public/img/bank/{kode}.svg), bukan logo resmi. Logo resmi dari bank boleh ditaruh dengan nama file yang sama.
 */
class Bank
{
    /** kode => [nama tampil, warna] */
    public const DAFTAR = [
        'bca' => ['BCA', '#0060AF'], 'bri' => ['BRI', '#00529C'], 'mandiri' => ['Mandiri', '#003D79'], 'bni' => ['BNI', '#F15A23'],
        'bsi' => ['BSI (Bank Syariah Indonesia)', '#00A39D'], 'btn' => ['BTN', '#0A4A99'], 'bjb' => ['bank bjb', '#1B5FAA'],
        'cimb' => ['CIMB Niaga', '#7E2A2A'], 'danamon' => ['Danamon', '#F36F21'], 'permata' => ['PermataBank', '#1A9B48'],
        'ocbc' => ['OCBC', '#D52B1E'], 'maybank' => ['Maybank', '#E9B200'], 'panin' => ['Panin Bank', '#1E4598'],
        'mega' => ['Bank Mega', '#E0A526'], 'muamalat' => ['Bank Muamalat', '#5B2C83'], 'btpn' => ['SMBC Indonesia (Jenius)', '#00A9E0'],
        'jago' => ['Bank Jago', '#F4A300'], 'seabank' => ['SeaBank', '#EE4D2D'], 'blu' => ['blu (BCA Digital)', '#1DA1F2'],
        'allo' => ['Allo Bank', '#E4002B'], 'neo' => ['Bank Neo Commerce', '#F7B800'], 'superbank' => ['Superbank', '#6C2BD9'],
        'krom' => ['Krom Bank', '#111111'], 'bukopin' => ['KB Bank', '#FFB81C'], 'sinarmas' => ['Bank Sinarmas', '#E31E24'],
        'uob' => ['UOB Indonesia', '#0B3D91'], 'hsbc' => ['HSBC Indonesia', '#DB0011'], 'bpd' => ['BPD lain', '#2D4F3E'],
        'lainnya' => ['Lainnya', '#5A6675'],
    ];

    public static function logo(?string $nama): string
    {
        $kode = static::kodeDari($nama) ?? 'lainnya';
        $berkas = is_file(public_path("img/bank/{$kode}.svg")) ? $kode : 'lainnya';

        return asset("img/bank/{$berkas}.svg").'?v=1';
    }

    /** Cari kode bank dari nama yang tersimpan (mis. "BCA" → bca). */
    public static function kodeDari(?string $nama): ?string
    {
        if (! $nama) {
            return null;
        }
        $n = mb_strtolower(trim($nama));
        foreach (self::DAFTAR as $k => [$tampil]) {
            if ($n === mb_strtolower($tampil) || $n === $k) {
                return $k;
            }
        }

        return null;
    }

    /** Pilihan untuk Select ->allowHtml(): nilai = nama bank. @return array<string,string> */
    public static function pilihan(): array
    {
        return collect(self::DAFTAR)->mapWithKeys(fn ($b, $k) => [$b[0] => '<span style="display:inline-flex;align-items:center;gap:10px">'
            .'<img src="'.e(asset("img/bank/{$k}.svg")).'?v=1" alt="" width="22" height="22" style="width:22px;height:22px;flex-shrink:0;border-radius:6px">'
            .e($b[0]).'</span>'])->all();
    }

    /**
     * Isian bank untuk formulir: pilih dari daftar; "Lainnya" memunculkan isian nama bank sendiri.
     * Nilai lama yang tidak ada di daftar tetap tampil (sebagai Lainnya + namanya).
     */
    public static function isian(string $kolom = 'bank_name', string $label = 'Bank', bool $wajib = false, ?\Closure $tampil = null): array
    {
        $lain = $kolom.'_lain';
        $tampil ??= fn () => true;

        return [
            \Filament\Forms\Components\Select::make($kolom)->label($label)->options(static::pilihan())->placeholder('Pilih bank')->allowHtml()->searchable()->native(false)->live()
                ->required($wajib)->visible($tampil)
                ->afterStateHydrated(function ($state, \Filament\Schemas\Components\Utilities\Set $set) use ($kolom, $lain) {
                    if ($state && ! static::kodeDari($state)) {
                        $set($kolom, 'Lainnya');
                        $set($lain, $state);
                    }
                })
                ->dehydrateStateUsing(fn ($state, \Filament\Schemas\Components\Utilities\Get $get) => $state === 'Lainnya' ? (trim((string) $get($lain)) ?: 'Lainnya') : $state),
            \Filament\Forms\Components\TextInput::make($lain)->label('Nama bank')->maxLength(60)->dehydrated(false)
                ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get($kolom) === 'Lainnya' && app()->call($tampil, ['get' => $get]))->required(fn (\Filament\Schemas\Components\Utilities\Get $get) => $get($kolom) === 'Lainnya'),
        ];
    }
}
