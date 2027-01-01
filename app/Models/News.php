<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class News extends Model
{
    use SoftDeletes;

    protected $table = 'news';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'body' => 'array',
            'highlights' => 'array',
            'date' => 'date',
            'featured' => 'boolean',
            'pinned' => 'boolean',
            'featured_until' => 'date',
            'pinned_until' => 'date',
        ];
    }

    public const STATUS = ['Draf' => 'Draf', 'Perlu ditinjau' => 'Perlu ditinjau', 'Terbit' => 'Terbit', 'Diarsipkan' => 'Diarsipkan'];
    public const KATEGORI = ['Pengumuman' => 'Pengumuman', 'Produk Baru' => 'Produk Baru', 'Komunitas' => 'Komunitas', 'Kegiatan' => 'Kegiatan', 'Info Layanan' => 'Info Layanan', 'Mutu' => 'Mutu'];
}
