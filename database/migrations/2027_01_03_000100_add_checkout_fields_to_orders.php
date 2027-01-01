<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->string('recipient_name')->nullable()->after('customer_id');
            $t->string('recipient_phone', 20)->nullable()->after('recipient_name');
            $t->string('city')->nullable()->after('shipping_address');
            $t->string('postal_code', 10)->nullable()->after('city');
            $t->timestamp('consent_at')->nullable()->after('notes')->comment('Persetujuan Kebijakan Privasi saat checkout');
            $t->string('access_token', 40)->nullable()->unique()->after('consent_at')->comment('Kunci tautan status pesanan untuk pelanggan');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['recipient_name', 'recipient_phone', 'city', 'postal_code', 'consent_at', 'access_token']));
    }
};
