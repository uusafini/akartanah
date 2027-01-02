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

    protected static function booted(): void
    {
        // SEO & terbit terisi otomatis bila kosong (tetap bisa diedit di formulir)
        static::saving(function ($m) {
            $m->slug = $m->slug ?: \App\Support\SeoOtomatis::alamat($m->title);
            $m->seo_title = $m->seo_title ?: \App\Support\SeoOtomatis::judul($m->title);
            $m->seo_description = $m->seo_description ?: \App\Support\SeoOtomatis::deskripsi($m->excerpt, $m->body);
            $m->focus_keyword = $m->focus_keyword ?: \App\Support\SeoOtomatis::kataKunci($m->title);
            if ($m->status === 'Terbit' && ! $m->date) {
                $m->date = today();
            }
        });
    }
}
