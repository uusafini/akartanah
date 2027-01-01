<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ongkir otomatis (RajaOngkir): layanan kurir, tujuan, berat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('shipping_service', 60)->nullable()->after('courier');
            $t->unsignedBigInteger('destination_id')->nullable()->after('postal_code')->comment('ID tujuan RajaOngkir');
            $t->string('destination_label')->nullable()->after('destination_id');
            $t->unsignedInteger('weight_gram')->nullable()->after('destination_label');
            $t->string('shipping_etd', 40)->nullable()->after('shipping_service');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['shipping_service', 'destination_id', 'destination_label', 'weight_gram', 'shipping_etd']));
    }
};
