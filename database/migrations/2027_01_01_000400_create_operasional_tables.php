<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 20)->unique()->comment('Kunci unik pelanggan, format 62xxx');
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->text('address')->nullable();
            $t->string('postal_code', 10)->nullable();
            $t->string('type', 20)->default('Pelanggan')->comment('Pelanggan, Reseller, Mitra');
            $t->boolean('marketing_consent')->default(false);
            $t->timestamp('consent_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('address')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('stock_levels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->integer('qty')->default(0);
            $t->integer('reserved')->default(0);
            $t->integer('min_qty')->default(0);
            $t->timestamps();
            $t->unique(['product_variant_id', 'warehouse_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20)->comment('Masuk, Keluar, Penyesuaian, Reservasi, Opname');
            $t->integer('qty');
            $t->integer('balance_after');
            $t->nullableMorphs('reference');
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('size')->nullable();
            $t->date('produced_at')->nullable();
            $t->string('origin')->nullable()->comment('Asal bahan');
            $t->decimal('ph', 4, 2)->nullable();
            $t->decimal('ec', 6, 2)->nullable()->comment('mS/cm');
            $t->decimal('moisture', 5, 2)->nullable()->comment('Kadar air %');
            $t->json('extra_tests')->nullable();
            $t->string('status', 20)->default('Menunggu uji')->comment('Menunggu uji, Lolos, Ditahan');
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel', 20)->default('web')->comment('web, chat, marketplace, live, toko');
            $t->string('status', 30)->default('Menunggu bayar');
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('shipping')->default(0);
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('tax')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->string('payment_method', 30)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('courier', 40)->nullable();
            $t->string('tracking_number', 60)->nullable();
            $t->text('shipping_address')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->unsignedInteger('qty');
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('total');
            $t->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 30);
            $t->nullableMorphs('subject');
            $t->json('changes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_log', 'order_items', 'orders', 'batches', 'stock_movements', 'stock_levels', 'warehouses', 'customers'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
