<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->string('code', 60)->nullable()->unique();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('pillar')->nullable();
            $t->string('audience')->nullable();
            $t->string('author')->default('Tim Agronomi AkarTanah');
            $t->string('excerpt', 400)->nullable();
            $t->text('summary')->nullable();
            $t->json('checklist')->nullable();
            $t->json('steps')->nullable();
            $t->text('note')->nullable();
            $t->json('faq')->nullable();
            $t->json('references')->nullable();
            $t->json('related_products')->nullable();
            $t->longText('body')->nullable()->comment('Isi bebas untuk artikel bertata letak khusus');
            $t->string('image')->nullable();
            $t->string('status', 20)->default('Draf')->comment('Draf, Perlu ditinjau, Terbit, Diarsipkan');
            $t->timestamp('published_at')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 300)->nullable();
            $t->string('focus_keyword')->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('news', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('category', 40)->default('Pengumuman');
            $t->date('date');
            $t->string('excerpt', 400)->nullable();
            $t->string('image')->nullable();
            $t->string('image_caption')->nullable();
            $t->json('body')->nullable()->comment('Daftar paragraf');
            $t->json('highlights')->nullable();
            $t->string('cta_target', 30)->nullable()->comment('whatsapp, catalog, community, profile');
            $t->string('cta_label')->nullable();
            $t->boolean('featured')->default(false);
            $t->date('featured_until')->nullable();
            $t->boolean('pinned')->default(false);
            $t->date('pinned_until')->nullable();
            $t->string('status', 20)->default('Draf');
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('eyebrow')->nullable();
            $t->text('intro')->nullable();
            $t->json('summary')->nullable();
            $t->json('sections')->nullable()->comment('[{h, p:[], list:[]}]');
            $t->boolean('is_legal')->default(false);
            $t->boolean('show_in_footer')->default(false);
            $t->string('status', 20)->default('Terbit');
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('city')->nullable();
            $t->string('role')->nullable();
            $t->string('quote', 300);
            $t->text('story')->nullable();
            $t->string('since')->nullable();
            $t->string('garden')->nullable();
            $t->string('photo')->nullable();
            $t->string('avatar')->nullable();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('rating')->default(5);
            $t->boolean('consent')->default(false)->comment('Pelanggan setuju nama, foto, cerita ditayangkan');
            $t->string('source')->nullable();
            $t->date('received_at')->nullable();
            $t->string('status', 20)->default('Sembunyi')->comment('Tampil, Sembunyi');
            $t->unsignedInteger('sort')->default(0);
            $t->text('internal_note')->nullable();
            $t->timestamps();
        });

        Schema::create('popups', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('status', 20)->default('Draf');
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->json('days')->nullable()->comment('0=Min..6=Sab; kosong = setiap hari');
            $t->time('time_start')->nullable();
            $t->time('time_end')->nullable();
            $t->string('frequency', 20)->default('hari')->comment('sesi, hari, sekali, selalu');
            $t->unsignedSmallInteger('delay_seconds')->nullable();
            $t->unsignedInteger('priority')->default(1);
            $t->string('ribbon')->nullable();
            $t->string('headline')->nullable();
            $t->string('subtitle')->nullable();
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->unsignedBigInteger('price_before')->nullable();
            $t->unsignedBigInteger('price_after')->nullable();
            $t->string('voucher_code', 40)->nullable();
            $t->boolean('countdown')->default(true);
            $t->string('cta_label')->nullable();
            $t->string('cta_action', 20)->default('wa')->comment('wa, produk, tautan');
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('cta_url')->nullable();
            $t->string('footnote')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->json('value')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'popups', 'testimonials', 'pages', 'news', 'articles'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
