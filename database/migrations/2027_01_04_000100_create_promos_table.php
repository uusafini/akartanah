<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $t) {
            $t->id();
            $t->string('title')->comment('Judul di kartu, mis. Starter Kit Panen Kota');
            $t->string('status', 20)->default('Draf')->comment('Draf, Aktif, Selesai');
            $t->unsignedBigInteger('promo_price')->comment('Harga promo untuk satu paket');
            $t->string('badge')->nullable()->comment('Kosong = otomatis "HEMAT xx%"');
            $t->string('image')->nullable();
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->unsignedInteger('quota')->nullable()->comment('Jumlah paket maksimal; kosong = tanpa batas');
            $t->unsignedSmallInteger('max_per_order')->default(5);
            $t->boolean('show_on_home')->default(true);
            $t->unsignedInteger('priority')->default(1);
            $t->string('cta_label')->default('Pesan');
            $t->text('notes')->nullable()->comment('Catatan internal');
            $t->timestamps();
        });
        Schema::create('promo_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('promo_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('qty')->default(1);
            $t->unsignedInteger('sort')->default(0);
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->foreignId('promo_id')->nullable()->after('batch_id')->constrained()->nullOnDelete();
            $t->boolean('promo_lead')->default(false)->after('promo_id')->comment('Baris pertama dari satu paket promo');
            $t->unsignedInteger('promo_qty')->nullable()->after('promo_lead')->comment('Jumlah paket promo (di baris pertama)');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('promo_id');
            $t->dropColumn(['promo_lead', 'promo_qty']);
        });
        Schema::dropIfExists('promo_items');
        Schema::dropIfExists('promos');
    }
};
