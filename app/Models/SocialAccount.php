<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SocialAccount extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true, 'show_on_site' => true, 'sort' => 0];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'show_on_site' => 'boolean', 'sort' => 'integer'];
    }

    /** platform => [nama, warna, singkatan, pola tautan dari username ({u}), awalan username] */
    public const PLATFORM = [
        'instagram' => ['Instagram', '#C13584', 'IG', 'https://www.instagram.com/{u}', '@'],
        'tiktok' => ['TikTok', '#111111', 'TT', 'https://www.tiktok.com/@{u}', '@'],
        'facebook' => ['Facebook', '#1877F2', 'FB', 'https://www.facebook.com/{u}', ''],
        'youtube' => ['YouTube', '#E02424', 'YT', 'https://www.youtube.com/@{u}', '@'],
        'x' => ['X (Twitter)', '#222222', 'X', 'https://x.com/{u}', '@'],
        'threads' => ['Threads', '#333333', 'TH', 'https://www.threads.net/@{u}', '@'],
        'linkedin' => ['LinkedIn', '#0A66C2', 'IN', 'https://www.linkedin.com/company/{u}', ''],
        'whatsapp' => ['Saluran WhatsApp', '#1FA855', 'WA', '', ''],
        'telegram' => ['Telegram', '#229ED9', 'TG', 'https://t.me/{u}', '@'],
        'pinterest' => ['Pinterest', '#CB1F27', 'PI', 'https://www.pinterest.com/{u}', ''],
        'shopee' => ['Shopee', '#EE4D2D', 'SH', 'https://shopee.co.id/{u}', ''],
        'tokopedia' => ['Tokopedia', '#03AC0E', 'TP', 'https://www.tokopedia.com/{u}', ''],
        'lainnya' => ['Lainnya', '#5A6675', '…', '', ''],
    ];

    public static function pilihan(): array
    {
        return collect(self::PLATFORM)->map(fn ($p) => $p[0])->all();
    }

    public function info(int $i): string
    {
        return (self::PLATFORM[$this->platform] ?? self::PLATFORM['lainnya'])[$i];
    }

    public function namaPlatform(): string
    {
        return $this->info(0);
    }

    public function warna(): string
    {
        return $this->info(1);
    }

    /** Username dengan awalan yang lazim, mis. @akartanah */
    public function tampilUsername(): ?string
    {
        if (blank($this->username)) {
            return null;
        }

        return $this->info(4).ltrim($this->username, '@');
    }

    public static function tautanDari(?string $platform, ?string $username): ?string
    {
        $pola = (self::PLATFORM[$platform] ?? null)[3] ?? '';
        $u = trim(ltrim((string) $username, '@'));

        return $pola && $u !== '' ? str_replace('{u}', rawurlencode($u), $pola) : null;
    }

    /** Ikon kotak berwarna dengan singkatan platform (SVG data URI), dipakai di tabel dan kartu. */
    /** Alamat logo platform (public/img/medsos/{platform}.svg); platform tanpa logo memakai ikon tautan. */
    public static function logo(?string $platform): string
    {
        $nama = $platform && is_file(public_path('img/medsos/'.$platform.'.svg')) ? $platform : 'lainnya';

        return asset('img/medsos/'.$nama.'.svg').'?v=2';
    }

    public function ikon(): string
    {
        return self::logo($this->platform);
    }

    /** Pilihan platform dengan logonya, untuk Select ->allowHtml(). @return array<string,string> */
    public static function pilihanBerlogo(): array
    {
        return collect(self::PLATFORM)->map(fn ($p, $k) => '<span style="display:inline-flex;align-items:center;gap:10px">'
            .'<img src="'.e(self::logo($k)).'" alt="" width="22" height="22" style="width:22px;height:22px;flex-shrink:0">'.e($p[0]).'</span>')->all();
    }

    /** Akun aktif untuk ditampilkan di website (di-cache, dihapus saat data berubah). */
    public static function untukSitus(): array
    {
        return Cache::remember('medsos:situs:v3', 600, fn () => self::query()->where('is_active', true)->where('show_on_site', true)
            ->whereNotNull('url')->where('url', '!=', '')->orderBy('sort')->orderBy('id')->get()
            ->map(fn ($a) => ['platform' => $a->platform, 'nama' => $a->namaPlatform(), 'username' => $a->tampilUsername(), 'url' => $a->url,
                'label' => $a->name, 'warna' => $a->warna(), 'singkat' => $a->info(2), 'logo' => self::logo($a->platform)])->all());
    }

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            $a->username = $a->username !== null ? trim(ltrim($a->username, '@')) : null;
            if (blank($a->url)) {
                $a->url = self::tautanDari($a->platform, $a->username) ?? '';
            }
        });
        static::saved(fn () => Cache::forget('medsos:situs:v3'));
        static::deleted(fn () => Cache::forget('medsos:situs:v3'));
    }
}
