<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Log aktivitas: siapa mengubah apa dan kapan. Hanya bisa dibaca; dihapus otomatis setelah 1 tahun. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('user_name', 120)->nullable();
            $t->string('user_role', 60)->nullable();
            $t->string('event', 20)->comment('buat, ubah, hapus, login, logout, login_gagal, aksi');
            $t->string('module', 60)->nullable();
            $t->nullableMorphs('subject');
            $t->string('subject_label')->nullable();
            $t->string('description')->nullable();
            $t->json('changes')->nullable()->comment('{kolom: [lama, baru]}');
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->uuid('batch')->nullable()->index();
            $t->index(['event', 'created_at']);
            $t->index(['module', 'created_at']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('log.lihat', 'web');
        Role::query()->where('name', 'Owner')->where('guard_name', 'web')->first()?->givePermissionTo('log.lihat');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Permission::query()->where('name', 'log.lihat')->delete();
    }
};
