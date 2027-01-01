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
    public function ikon(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="'.$this->warna().'"/>'
            .'<text x="32" y="33" dy=".35em" text-anchor="middle" font-family="Plus Jakarta Sans,system-ui,sans-serif" font-size="'.(mb_strlen($this->info(2)) > 1 ? 24 : 30).'" font-weight="800" fill="#fff">'
            .htmlspecialchars($this->info(2), ENT_XML1).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** Akun aktif untuk ditampilkan di website (di-cache, dihapus saat data berubah). */
    public static function untukSitus(): array
    {
        return Cache::remember('medsos:situs:v2', 600, fn () => self::query()->where('is_active', true)->where('show_on_site', true)
            ->whereNotNull('url')->where('url', '!=', '')->orderBy('sort')->orderBy('id')->get()
            ->map(fn ($a) => ['platform' => $a->platform, 'nama' => $a->namaPlatform(), 'username' => $a->tampilUsername(), 'url' => $a->url,
                'label' => $a->name, 'warna' => $a->warna(), 'singkat' => $a->info(2)])->all());
    }

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            $a->username = $a->username !== null ? trim(ltrim($a->username, '@')) : null;
            if (blank($a->url)) {
                $a->url = self::tautanDari($a->platform, $a->username) ?? '';
            }
        });
        static::saved(fn () => Cache::forget('medsos:situs:v2'));
        static::deleted(fn () => Cache::forget('medsos:situs:v2'));
    }
}
