<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kamus keahlian bersama: sekali diketik, muncul sebagai pilihan untuk karyawan lain.
        Schema::create('skills', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->timestamps();
        });
        Schema::create('employee_skills', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->foreignId('skill_id')->constrained()->restrictOnDelete();
            $t->string('level', 20)->default('Bisa');
            $t->string('note', 160)->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['employee_id', 'skill_id']);
        });
        Schema::table('employees', function (Blueprint $t) {
            $t->json('licenses')->nullable()->after('documents');     // SIM: [{jenis, berlaku}]
            $t->json('educations')->nullable()->after('licenses');    // [{jenjang, institusi, jurusan, lulus}]
            $t->json('experiences')->nullable()->after('educations'); // [{perusahaan, jabatan, mulai, selesai, uraian}]
        });

        $awal = ['Pemrograman', 'Landscape', 'Mengemudi', 'Bangunan / sipil', 'Budidaya tanaman', 'Pembibitan', 'Pengomposan',
            'Penjualan', 'Desain grafis', 'Fotografi & video', 'Akuntansi', 'Administrasi', 'Kelistrikan', 'Pengelasan'];
        DB::table('skills')->insert(array_map(fn ($n) => ['name' => $n, 'created_at' => now(), 'updated_at' => now()], $awal));
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['licenses', 'educations', 'experiences']));
        Schema::dropIfExists('employee_skills');
        Schema::dropIfExists('skills');
    }
};
