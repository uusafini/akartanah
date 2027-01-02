<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    protected $table = 'articles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'steps' => 'array',
            'faq' => 'array',
            'references' => 'array',
            'related_products' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public const STATUS = ['Draf' => 'Draf', 'Perlu ditinjau' => 'Perlu ditinjau', 'Terbit' => 'Terbit', 'Diarsipkan' => 'Diarsipkan'];

    protected static function booted(): void
    {
        // SEO & terbit terisi otomatis bila kosong (tetap bisa diedit di formulir)
        static::saving(function ($m) {
            $m->slug = $m->slug ?: \App\Support\SeoOtomatis::alamat($m->title);
            $m->seo_title = $m->seo_title ?: \App\Support\SeoOtomatis::judul($m->title);
            $m->seo_description = $m->seo_description ?: \App\Support\SeoOtomatis::deskripsi($m->excerpt, $m->summary);
            $m->focus_keyword = $m->focus_keyword ?: \App\Support\SeoOtomatis::kataKunci($m->title);
            if ($m->status === 'Terbit' && ! $m->published_at) {
                $m->published_at = today();
            }
        });
    }
}
