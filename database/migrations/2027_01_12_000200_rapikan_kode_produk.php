<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Kode produk lama "q1, q2, …" diganti kode yang bermakna, diturunkan dari SKU variannya
 * (mis. varian AT-PT-NEEM-100 dan AT-PT-NEEM-250R → produk AT-PT-NEEM).
 * Tautan "produk terkait" di artikel ikut diperbarui.
 */
return new class extends Migration
{
    public function up(): void
    {
        \App\Support\KodeProduk::rapikan();
    }

    public function down(): void
    {
        // Tidak dikembalikan: kode lama tidak bermakna.
    }
};
