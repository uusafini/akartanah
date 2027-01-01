<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Tahap 1 persediaan: Barang, satuan beli, pemasok, opname.
 * Stok dan mutasi pindah dari varian produk ke Barang (jumlah desimal, harga pokok per mutasi).
 * Setiap varian produk (kecuali kategori Paket & Edukasi) dibuatkan satu barang jadi yang terhubung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('contact_person')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->string('city', 80)->nullable();
            $t->text('bank_account')->nullable();
            $t->unsignedSmallInteger('payment_terms_days')->default(0);
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('name');
            $t->string('type', 30)->comment('Bahan baku, Kemasan, Barang jadi beli, Barang jadi produksi, Perlengkapan');
            $t->string('procurement', 20)->default('Beli')->comment('Beli, Produksi, Beli & produksi');
            $t->string('unit', 20)->default('pcs')->comment('Satuan dasar stok');
            $t->decimal('min_stock', 14, 3)->default(0);
            $t->decimal('avg_cost', 14, 2)->default(0)->comment('HPP rata-rata tertimbang per satuan dasar');
            $t->decimal('last_cost', 14, 2)->nullable();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('batch_line', 10)->nullable()->comment('Kode lini untuk nomor batch, mis. GL');
            $t->string('batch_code', 10)->nullable()->comment('Kode produk untuk nomor batch, mis. CP');
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['type', 'is_active']);
        });

        Schema::create('item_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->string('name', 30);
            $t->decimal('factor', 14, 3)->comment('Isi dalam satuan dasar');
            $t->timestamps();
            $t->unique(['item_id', 'name']);
        });

        Schema::table('product_variants', function (Blueprint $t) {
            $t->foreignId('item_id')->nullable()->after('product_id')->unique()->constrained()->nullOnDelete();
            $t->boolean('allow_preorder')->default(false)->after('is_active');
        });

        // Stok lama (per varian, bilangan bulat) belum pernah dipakai; diganti tabel berbasis Barang.
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');

        Schema::create('stock_levels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 14, 3)->default(0);
            $t->decimal('reserved', 14, 3)->default(0)->comment('Dicadangkan untuk pesanan');
            $t->decimal('held', 14, 3)->default(0)->comment('Tertahan menunggu batch Lolos');
            $t->timestamps();
            $t->unique(['item_id', 'warehouse_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->date('moved_on');
            $t->string('type', 30);
            $t->decimal('qty', 14, 3)->comment('Positif masuk, negatif keluar');
            $t->decimal('unit_cost', 14, 2)->default(0);
            $t->decimal('balance_after', 14, 3);
            $t->nullableMorphs('reference');
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['item_id', 'warehouse_id', 'id']);
            $t->index(['moved_on', 'type']);
        });

        Schema::create('stock_counts', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->date('counted_on');
            $t->string('status', 20)->default('Draf')->comment('Draf, Disetujui, Batal');
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('stock_count_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stock_count_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->cascadeOnDelete();
            $t->decimal('system_qty', 14, 3)->nullable()->comment('Diisi saat disetujui');
            $t->decimal('counted_qty', 14, 3)->nullable();
            $t->decimal('unit_cost', 14, 2)->nullable()->comment('HPP awal bila barang belum punya HPP');
            $t->string('note')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['stock_count_id', 'item_id']);
        });

        $this->buatBarangDariVarian();
        $this->tambahIzin();
    }

    private function buatBarangDariVarian(): void
    {
        $paket = DB::table('categories')->where('name', 'Paket & Edukasi')->value('id');
        $varian = DB::table('product_variants as v')->join('products as p', 'p.id', '=', 'v.product_id')
            ->whereNull('p.deleted_at')
            ->when($paket, fn ($q) => $q->where(fn ($w) => $w->whereNull('p.category_id')->orWhere('p.category_id', '!=', $paket)))
            ->orderBy('p.id')->orderBy('v.sort')->orderBy('v.id')
            ->get(['v.id', 'v.sku', 'v.name as varian', 'p.name as produk', 'p.collections']);

        $sekarang = now();
        foreach ($varian as $v) {
            $galuh = in_array('seri-galuh', (array) json_decode((string) $v->collections, true), true);
            $id = DB::table('items')->insertGetId([
                'code' => $v->sku,
                'name' => trim($v->produk.' · '.$v->varian),
                'type' => $galuh ? 'Barang jadi produksi' : 'Barang jadi beli',
                'procurement' => $galuh ? 'Produksi' : 'Beli',
                'unit' => 'pcs',
                'is_active' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
            DB::table('product_variants')->where('id', $v->id)->update(['item_id' => $id]);
        }
    }

    private function tambahIzin(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['pembelian.lihat', 'pembelian.ubah', 'produksi.lihat', 'produksi.ubah'] as $n) {
            Permission::findOrCreate($n, 'web');
        }
        $beri = [
            'Owner' => ['pembelian.lihat', 'produksi.lihat'],
            'Admin' => ['pembelian.lihat', 'pembelian.ubah', 'produksi.lihat'],
            'Staf' => ['produksi.lihat', 'produksi.ubah'],
        ];
        foreach ($beri as $peran => $izin) {
            if ($role = Role::query()->where('name', $peran)->where('guard_name', 'web')->first()) {
                $role->givePermissionTo($izin);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_count_items');
        Schema::dropIfExists('stock_counts');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');
        Schema::table('product_variants', function (Blueprint $t) {
            $t->dropConstrainedForeignId('item_id');
            $t->dropColumn('allow_preorder');
        });
        Schema::dropIfExists('item_units');
        Schema::dropIfExists('items');
        Schema::dropIfExists('suppliers');
    }
};
