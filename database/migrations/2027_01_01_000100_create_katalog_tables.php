<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('code', 20)->nullable();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('menu')->nullable()->comment('Kelompok menu di situs, mis. Plant Care');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique()->comment('Kode produk dari prototipe, mis. p53');
            $t->string('slug')->unique();
            $t->string('name');
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('subcategory')->nullable();
            $t->string('line')->nullable()->comment('Lini: Originals, Select, Solutions, Learn, Seri Galuh');
            $t->string('status', 20)->default('Aktif')->comment('Aktif, Uji pasar, Nonaktif');
            $t->string('wave', 5)->nullable();
            $t->string('badge')->nullable();
            $t->string('short_description', 300)->nullable();
            $t->text('description')->nullable();
            $t->string('suitability', 500)->nullable();
            $t->string('limitation', 500)->nullable();
            $t->json('specs')->nullable();
            $t->json('collections')->nullable();
            $t->string('image')->nullable();
            $t->json('gallery')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('seo_description', 300)->nullable();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('sku', 60)->unique();
            $t->string('name');
            $t->unsignedBigInteger('price')->comment('Harga dalam rupiah, angka bulat');
            $t->unsignedInteger('weight_gram')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('price_tiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('min_qty');
            $t->unsignedBigInteger('price');
            $t->string('label')->nullable()->comment('Mis. Reseller, Grosir');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_tiers');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
