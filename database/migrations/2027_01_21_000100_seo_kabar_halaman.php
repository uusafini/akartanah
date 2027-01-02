<?php

use App\Support\SeoOtomatis;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kolom SEO untuk kabar & halaman, lalu isi otomatis kolom SEO yang masih kosong di semua konten. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['news', 'pages'] as $t) {
            if (! Schema::hasColumn($t, 'seo_title')) {
                Schema::table($t, function (Blueprint $b) {
                    $b->string('seo_title')->nullable();
                    $b->string('seo_description', 320)->nullable();
                    $b->string('focus_keyword')->nullable();
                });
            }
        }
        if (! Schema::hasColumn('pages', 'published_at')) {
            Schema::table('pages', fn (Blueprint $b) => $b->date('published_at')->nullable());
        }

        $json = fn ($v) => is_string($v) ? (json_decode($v, true) ?? $v) : $v;
        foreach (DB::table('articles')->get() as $r) {
            DB::table('articles')->where('id', $r->id)->update(array_filter([
                'seo_title' => $r->seo_title ?: SeoOtomatis::judul($r->title),
                'seo_description' => $r->seo_description ?: SeoOtomatis::deskripsi($r->excerpt, $r->summary),
                'focus_keyword' => $r->focus_keyword ?: SeoOtomatis::kataKunci($r->title),
                'published_at' => $r->published_at ?: ($r->status === 'Terbit' ? substr((string) $r->created_at, 0, 10) : null),
            ], fn ($v) => $v !== null && $v !== ''));
        }
        foreach (DB::table('news')->get() as $r) {
            DB::table('news')->where('id', $r->id)->update(array_filter([
                'seo_title' => SeoOtomatis::judul($r->title),
                'seo_description' => SeoOtomatis::deskripsi($r->excerpt, $json($r->body)),
                'focus_keyword' => SeoOtomatis::kataKunci($r->title),
            ]));
        }
        foreach (DB::table('pages')->get() as $r) {
            DB::table('pages')->where('id', $r->id)->update(array_filter([
                'seo_title' => SeoOtomatis::judul($r->title),
                'seo_description' => SeoOtomatis::deskripsi($r->intro, $json($r->summary)),
                'focus_keyword' => SeoOtomatis::kataKunci($r->title),
                'published_at' => $r->status === 'Terbit' ? substr((string) $r->created_at, 0, 10) : null,
            ]));
        }
    }

    public function down(): void
    {
        foreach (['news', 'pages'] as $t) {
            if (Schema::hasColumn($t, 'seo_title')) {
                Schema::table($t, fn (Blueprint $b) => $b->dropColumn(['seo_title', 'seo_description', 'focus_keyword']));
            }
        }
        if (Schema::hasColumn('pages', 'published_at')) {
            Schema::table('pages', fn (Blueprint $b) => $b->dropColumn('published_at'));
        }
    }
};
