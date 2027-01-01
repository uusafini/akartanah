<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tahap 2: nota pembelian, baris barang, pembayaran (hutang). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $t->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $t->date('purchased_on');
            $t->string('supplier_invoice', 60)->nullable()->comment('Nomor nota dari pemasok');
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('shipping')->default(0);
            $t->unsignedBigInteger('other_cost')->default(0);
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('tax')->default(0)->comment('PPN masukan, tidak masuk HPP');
            $t->unsignedBigInteger('total')->default(0);
            $t->unsignedBigInteger('paid')->default(0);
            $t->string('receive_status', 20)->default('Belum diterima')->comment('Belum diterima, Sebagian, Diterima');
            $t->string('payment_status', 20)->default('Belum bayar')->comment('Belum bayar, Sebagian, Lunas');
            $t->date('due_on')->nullable();
            $t->boolean('is_cancelled')->default(false);
            $t->string('invoice_file')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['payment_status', 'due_on']);
        });

        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained()->restrictOnDelete();
            $t->decimal('qty', 14, 3)->comment('Dalam satuan beli');
            $t->string('unit_name', 30)->comment('Satuan beli saat nota dibuat');
            $t->decimal('unit_factor', 14, 3)->default(1)->comment('Isi satuan beli dalam satuan dasar');
            $t->decimal('price', 14, 2)->comment('Harga per satuan beli');
            $t->decimal('received_qty', 14, 3)->default(0)->comment('Dalam satuan beli');
            $t->decimal('unit_cost', 14, 2)->default(0)->comment('Harga pokok per satuan dasar, termasuk bagian ongkir');
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('purchase_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->date('paid_on');
            $t->unsignedBigInteger('amount');
            $t->string('method', 30)->default('Transfer');
            $t->string('proof_file')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_payments');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
    }
};
