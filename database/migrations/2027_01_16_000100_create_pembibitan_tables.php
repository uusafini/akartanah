<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pembibitan tanaman hias dan buah: protokol tanaman, batch, jurnal kegiatan, panen.
 * Overhead dihitung otomatis per lokasi: biaya bulanan ÷ 30 ÷ kapasitas bibit = Rp per bibit per hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $t) {
            $t->unsignedBigInteger('nursery_overhead_monthly')->default(0)->comment('Biaya overhead area pembibitan per bulan');
            $t->unsignedInteger('nursery_capacity')->default(0)->comment('Kapasitas bibit area pembibitan');
            $t->unsignedInteger('labor_rate_hour')->default(0)->comment('Upah tenaga per jam');
        });

        Schema::create('plant_protocols', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('variety')->nullable();
            $t->string('category', 30)->default('Tanaman hias')->comment('Tanaman hias, Tanaman buah');
            $t->string('method', 30)->default('Semai biji');
            $t->json('stages')->nullable()->comment('[{nama, hari}]');
            $t->decimal('target_germination', 5, 2)->default(80)->comment('% yang tumbuh dari yang ditanam');
            $t->decimal('target_survival', 5, 2)->default(90)->comment('% yang jadi bibit siap jual dari yang tumbuh');
            $t->foreignId('output_item_id')->nullable()->constrained('items')->nullOnDelete();
            $t->json('care')->nullable()->comment('[{kegiatan, mulai_hari, tiap_hari, sampai_hari, catatan}]');
            $t->text('ready_standard')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('plant_protocol_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plant_protocol_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->string('stage', 20)->default('Semai')->comment('Semai, Sapih');
            $t->decimal('per_seedling', 14, 4)->default(1);
            $t->decimal('loss_pct', 5, 2)->default(0);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('nursery_batches', function (Blueprint $t) {
            $t->id();
            $t->string('code', 30)->unique();
            $t->foreignId('plant_protocol_id')->constrained()->restrictOnDelete();
            $t->foreignId('output_item_id')->nullable()->constrained('items')->nullOnDelete();
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->string('spot')->nullable()->comment('Rak, bedeng, atau blok');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('Penanggung jawab');
            $t->string('source', 20)->default('Beli')->comment('Beli, Indukan sendiri');
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('seed_lot')->nullable();
            $t->date('sown_on');
            $t->unsignedInteger('sown_qty');
            $t->unsignedInteger('germinated_qty')->nullable();
            $t->string('stage', 40)->default('Semai');
            $t->date('expected_ready_on')->nullable();
            $t->string('status', 20)->default('Berjalan')->comment('Berjalan, Selesai, Gagal');
            $t->decimal('overhead_rate', 12, 4)->default(0)->comment('Rp per bibit per hari');
            $t->decimal('harvested_cost', 16, 2)->default(0)->comment('Biaya yang sudah dibebankan ke bibit yang dipanen');
            $t->date('closed_on')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'sown_on']);
        });

        Schema::create('nursery_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('nursery_batch_id')->constrained()->cascadeOnDelete();
            $t->date('done_on');
            $t->string('activity', 40);
            $t->string('stage_to', 40)->nullable();
            $t->unsignedInteger('germinated_qty')->nullable();
            $t->unsignedInteger('dead_qty')->default(0);
            $t->unsignedInteger('cull_qty')->default(0);
            $t->unsignedSmallInteger('labor_people')->default(0);
            $t->decimal('labor_hours', 6, 2)->default(0);
            $t->unsignedBigInteger('labor_cost')->default(0);
            $t->decimal('material_cost', 16, 2)->default(0);
            $t->json('photos')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['nursery_batch_id', 'done_on']);
        });

        Schema::create('nursery_log_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('nursery_log_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('qty', 14, 3);
            $t->decimal('unit_cost', 14, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('nursery_harvests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('nursery_batch_id')->constrained()->cascadeOnDelete();
            $t->date('harvested_on');
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->string('grade', 10)->default('A');
            $t->unsignedInteger('qty');
            $t->decimal('unit_cost', 14, 2)->default(0);
            $t->decimal('total_cost', 16, 2)->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['pembibitan.lihat', 'pembibitan.ubah'] as $n) {
            Permission::findOrCreate($n, 'web');
        }
        foreach (['Owner' => ['pembibitan.lihat'], 'Admin' => ['pembibitan.lihat', 'pembibitan.ubah'], 'Staf' => ['pembibitan.lihat', 'pembibitan.ubah']] as $peran => $izin) {
            Role::query()->where('name', $peran)->where('guard_name', 'web')->first()?->givePermissionTo($izin);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('nursery_harvests');
        Schema::dropIfExists('nursery_log_items');
        Schema::dropIfExists('nursery_logs');
        Schema::dropIfExists('nursery_batches');
        Schema::dropIfExists('plant_protocol_items');
        Schema::dropIfExists('plant_protocols');
        Schema::table('warehouses', fn (Blueprint $t) => $t->dropColumn(['nursery_overhead_monthly', 'nursery_capacity', 'labor_rate_hour']));
        Permission::query()->whereIn('name', ['pembibitan.lihat', 'pembibitan.ubah'])->delete();
    }
};
