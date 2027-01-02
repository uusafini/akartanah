<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Harga jual hanya boleh diubah Owner dan Superadmin (izin produk.harga).
 * Varian baru dari pengguna tanpa izin ini disimpan nonaktif dengan tanda "menunggu harga".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('product_variants', 'price_pending')) {
            Schema::table('product_variants', function (Blueprint $t) {
                $t->boolean('price_pending')->default(false)->after('compare_price');
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('produk.harga', 'web');
        Role::query()->where('name', 'Owner')->where('guard_name', 'web')->first()?->givePermissionTo('produk.harga');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'produk.harga')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        if (Schema::hasColumn('product_variants', 'price_pending')) {
            Schema::table('product_variants', fn (Blueprint $t) => $t->dropColumn('price_pending'));
        }
    }
};
