<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $table = 'pages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'sections' => 'array',
            'is_legal' => 'boolean',
            'show_in_footer' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // SEO & terbit terisi otomatis bila kosong (tetap bisa diedit di formulir)
        static::saving(function ($m) {
            $m->slug = $m->slug ?: \App\Support\SeoOtomatis::alamat($m->title);
            $m->seo_title = $m->seo_title ?: \App\Support\SeoOtomatis::judul($m->title);
            $m->seo_description = $m->seo_description ?: \App\Support\SeoOtomatis::deskripsi($m->intro, $m->summary);
            $m->focus_keyword = $m->focus_keyword ?: \App\Support\SeoOtomatis::kataKunci($m->title);
            if ($m->status === 'Terbit' && ! $m->published_at) {
                $m->published_at = today();
            }
        });
    }
}
