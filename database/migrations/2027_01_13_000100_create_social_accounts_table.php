<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Akun media sosial perusahaan (Pengaturan › Medsos). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('platform', 30);
            $t->string('name')->nullable()->comment('Nama tampilan, mis. AkarTanah Official');
            $t->string('username', 100)->nullable();
            $t->string('url', 500);
            $t->string('description')->nullable()->comment('Keterangan internal, mis. akun untuk edukasi');
            $t->boolean('is_active')->default(true);
            $t->boolean('show_on_site')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
