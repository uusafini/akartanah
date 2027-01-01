<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->string('name');
            $t->string('role');
            $t->string('nickname')->nullable();
            $t->string('intro')->nullable();
            $t->text('focus')->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->string('photo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('kb_categories', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('description')->nullable()->comment('Keterangan untuk AI');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('kb_items', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('kb_category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('type', 30)->default('Fakta');
            $t->text('answer');
            $t->json('questions')->nullable();
            $t->json('keywords')->nullable();
            $t->text('limits')->nullable()->comment('Hal yang tidak boleh dikatakan');
            $t->string('follow_up', 20)->default('tidak');
            $t->json('personas')->nullable()->comment('Kosong = semua persona');
            $t->boolean('important')->default(false);
            $t->date('valid_until')->nullable();
            $t->string('source')->nullable();
            $t->date('verified_at')->nullable();
            $t->string('status', 20)->default('Aktif');
            $t->text('internal_note')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('quick_replies', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('body');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['quick_replies', 'kb_items', 'kb_categories', 'personas'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
