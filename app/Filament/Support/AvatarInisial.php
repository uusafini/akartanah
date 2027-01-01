<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Foto profil berupa inisial yang dibuat di server sendiri (tanpa ui-avatars.com). */
class AvatarInisial implements AvatarProvider
{
    public const WARNA = ['#2D4F3E', '#4A7A57', '#8C5A2B', '#A9461F', '#3F6B7A', '#6B4E8C', '#7A6A2D', '#2F5D50'];

    public function get(Model|Authenticatable $record): string
    {
        return self::svg(Filament::getNameForDefaultAvatar($record));
    }

    public static function svg(?string $nama): string
    {
        $nama = trim((string) $nama) ?: '?';
        $kata = preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s]/u', '', $nama)) ?: [];
        $ini = mb_strtoupper(mb_substr($kata[0] ?? '?', 0, 1).mb_substr($kata[1] ?? '', 0, 1));
        $warna = self::WARNA[abs(crc32(mb_strtolower($nama))) % count(self::WARNA)];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="'.$warna.'"/>'
            .'<text x="32" y="33" dy=".35em" text-anchor="middle" font-family="Plus Jakarta Sans,system-ui,sans-serif" font-size="26" font-weight="700" fill="#FAF8EF">'
            .htmlspecialchars($ini ?: '?', ENT_XML1).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
