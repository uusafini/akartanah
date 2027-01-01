<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Keuangan: daftar akun, jurnal berpasangan (otomatis dari penjualan, stok, pembelian, hutang),
 * uang masuk/keluar/pindah dana, aset tetap dan penyusutan. Mengikuti susunan SAK EMKM.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();
            $t->string('name');
            $t->string('type', 20)->comment('Aset, Kewajiban, Ekuitas, Pendapatan, Beban');
            $t->string('group', 40)->nullable()->comment('Pengelompokan di laporan');
            $t->string('key', 40)->nullable()->unique()->comment('Akun sistem untuk jurnal otomatis');
            $t->boolean('is_cash')->default(false)->comment('Kas / bank / saldo marketplace');
            $t->boolean('for_in')->default(false)->comment('Bisa dipilih sebagai kategori uang masuk');
            $t->boolean('for_out')->default(false)->comment('Bisa dipilih sebagai kategori uang keluar');
            $t->boolean('is_contra')->default(false)->comment('Saldo normal berlawanan, mis. akumulasi penyusutan');
            $t->string('bank_name', 60)->nullable();
            $t->string('bank_number', 40)->nullable();
            $t->string('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('journals', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->date('date');
            $t->string('kind', 20)->comment('Saldo awal, Uang masuk, Uang keluar, Pindah dana, Otomatis, Penyusutan, Manual');
            $t->string('description');
            $t->string('source_key', 80)->nullable()->unique()->comment('Kunci idempoten jurnal otomatis');
            $t->nullableMorphs('source');
            $t->unsignedBigInteger('amount')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['date', 'kind']);
        });

        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $t->foreignId('account_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('debit')->default(0);
            $t->unsignedBigInteger('credit')->default(0);
            $t->string('memo')->nullable();
            $t->index(['account_id', 'journal_id']);
        });

        Schema::create('cash_transactions', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('type', 10)->comment('Masuk, Keluar, Pindah');
            $t->foreignId('cash_account_id')->constrained('accounts')->restrictOnDelete()->comment('Kas asal (keluar/pindah) atau tujuan (masuk)');
            $t->foreignId('category_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
            $t->foreignId('to_account_id')->nullable()->constrained('accounts')->restrictOnDelete()->comment('Kas tujuan untuk pindah dana');
            $t->unsignedBigInteger('amount');
            $t->string('party')->nullable()->comment('Diterima dari / dibayar ke');
            $t->string('description');
            $t->json('proofs')->nullable();
            $t->foreignId('journal_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['date', 'type']);
        });

        Schema::create('fixed_assets', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category', 40)->default('Peralatan');
            $t->date('acquired_on');
            $t->unsignedBigInteger('cost');
            $t->unsignedBigInteger('residual')->default(0)->comment('Nilai sisa di akhir umur');
            $t->unsignedSmallInteger('life_months')->comment('Umur manfaat (bulan)');
            $t->string('funding', 20)->default('Kas')->comment('Kas, Hutang, Saldo awal');
            $t->foreignId('cash_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $t->date('disposed_on')->nullable();
            $t->unsignedBigInteger('disposal_amount')->nullable();
            $t->foreignId('disposal_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $t->string('location')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::table('purchase_payments', function (Blueprint $t) {
            $t->foreignId('cash_account_id')->nullable()->after('method')->constrained('accounts')->nullOnDelete();
        });

        // Daftar akun bawaan
        $akun = [
            // kode, nama, jenis, kelompok, kunci, kas, masuk, keluar, kontra
            ['1-101', 'Kas tunai', 'Aset', 'Kas & bank', 'kas', 1, 0, 0, 0],
            ['1-103', 'Saldo marketplace', 'Aset', 'Kas & bank', 'marketplace', 1, 0, 0, 0],
            ['1-201', 'Piutang usaha', 'Aset', 'Piutang', 'piutang', 0, 1, 0, 0],
            ['1-301', 'Persediaan barang', 'Aset', 'Persediaan', 'persediaan', 0, 0, 0, 0],
            ['1-401', 'Pajak dibayar di muka (PPN masukan)', 'Aset', 'Aset lancar lain', 'ppn_masukan', 0, 0, 0, 0],
            ['1-402', 'Uang muka & biaya dibayar di muka', 'Aset', 'Aset lancar lain', null, 0, 1, 1, 0],
            ['1-501', 'Aset tetap', 'Aset', 'Aset tetap', 'aset_tetap', 0, 0, 0, 0],
            ['1-502', 'Akumulasi penyusutan', 'Aset', 'Aset tetap', 'akumulasi', 0, 0, 0, 1],
            ['2-101', 'Hutang usaha (pemasok)', 'Kewajiban', 'Hutang', 'hutang_usaha', 0, 0, 0, 0],
            ['2-102', 'Hutang lain-lain', 'Kewajiban', 'Hutang', 'hutang_lain', 0, 1, 1, 0],
            ['2-201', 'Hutang pajak (PPN keluaran)', 'Kewajiban', 'Hutang', 'ppn_keluaran', 0, 0, 1, 0],
            ['2-301', 'Pinjaman', 'Kewajiban', 'Pinjaman', 'pinjaman', 0, 1, 1, 0],
            ['3-101', 'Modal pemilik', 'Ekuitas', 'Modal', 'modal', 0, 1, 0, 0],
            ['3-102', 'Pengambilan pemilik (prive)', 'Ekuitas', 'Modal', 'prive', 0, 0, 1, 1],
            ['3-201', 'Laba ditahan', 'Ekuitas', 'Laba', 'laba_ditahan', 0, 0, 0, 0],
            ['4-101', 'Penjualan', 'Pendapatan', 'Pendapatan usaha', 'penjualan', 0, 1, 0, 0],
            ['4-102', 'Pendapatan ongkos kirim', 'Pendapatan', 'Pendapatan usaha', 'pendapatan_ongkir', 0, 0, 0, 0],
            ['4-201', 'Pendapatan lain-lain', 'Pendapatan', 'Pendapatan lain', 'pendapatan_lain', 0, 1, 0, 0],
            ['5-101', 'Harga pokok penjualan', 'Beban', 'Harga pokok', 'hpp', 0, 0, 0, 0],
            ['5-102', 'Selisih & kerusakan persediaan', 'Beban', 'Harga pokok', 'selisih_persediaan', 0, 0, 0, 0],
            ['5-103', 'Biaya produksi & pembibitan ke persediaan', 'Beban', 'Harga pokok', 'alokasi_produksi', 0, 0, 0, 0],
            ['6-101', 'Gaji & upah', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-102', 'Sewa', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-103', 'Listrik, air & internet', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-104', 'Transportasi & pengiriman', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-105', 'Iklan & promosi', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-106', 'Biaya marketplace & pembayaran', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-107', 'Perlengkapan & alat tulis', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-108', 'Perawatan & perbaikan', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-109', 'Penyusutan aset tetap', 'Beban', 'Beban operasional', 'beban_penyusutan', 0, 0, 0, 0],
            ['6-110', 'Pajak & perizinan', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['6-199', 'Beban operasional lain', 'Beban', 'Beban operasional', null, 0, 0, 1, 0],
            ['7-101', 'Bunga & biaya bank', 'Beban', 'Beban lain', null, 0, 0, 1, 0],
            ['7-102', 'Selisih pembelian & pembulatan', 'Beban', 'Beban lain', 'selisih_pembelian', 0, 0, 0, 0],
            ['7-103', 'Rugi (laba) pelepasan aset', 'Beban', 'Beban lain', 'pelepasan_aset', 0, 0, 0, 0],
        ];
        $now = now();
        foreach ($akun as $i => [$kode, $nama, $jenis, $kel, $kunci, $kas, $masuk, $keluar, $kontra]) {
            DB::table('accounts')->insert([
                'code' => $kode, 'name' => $nama, 'type' => $jenis, 'group' => $kel, 'key' => $kunci, 'is_cash' => (bool) $kas,
                'for_in' => (bool) $masuk, 'for_out' => (bool) $keluar, 'is_contra' => (bool) $kontra, 'sort' => $i, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        // Rekening bank dari Pengaturan situs menjadi akun kas
        $situs = json_decode((string) DB::table('settings')->where('key', 'situs')->value('value'), true) ?: [];
        foreach (array_values((array) ($situs['rekening'] ?? [])) as $i => $r) {
            $bank = trim((string) ($r['bank'] ?? 'Bank'));
            DB::table('accounts')->insert([
                'code' => '1-102'.($i ? '-'.($i + 1) : ''), 'name' => 'Bank '.$bank.(isset($r['nomor']) ? ' '.substr(preg_replace('/\D/', '', (string) $r['nomor']), -4) : ''),
                'type' => 'Aset', 'group' => 'Kas & bank', 'key' => $i === 0 ? 'bank' : null, 'is_cash' => true,
                'bank_name' => $bank, 'bank_number' => $r['nomor'] ?? null, 'sort' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        if (! DB::table('accounts')->where('key', 'bank')->exists()) {
            DB::table('accounts')->insert(['code' => '1-102', 'name' => 'Bank', 'type' => 'Aset', 'group' => 'Kas & bank', 'key' => 'bank', 'is_cash' => true, 'sort' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['keuangan.lihat', 'keuangan.ubah'] as $n) {
            Permission::findOrCreate($n, 'web');
        }
        Role::query()->where('name', 'Owner')->where('guard_name', 'web')->first()?->givePermissionTo(['keuangan.lihat', 'keuangan.ubah']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('purchase_payments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('cash_account_id');
        });
        Schema::dropIfExists('fixed_assets');
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('accounts');
        Permission::query()->whereIn('name', ['keuangan.lihat', 'keuangan.ubah'])->delete();
    }
};
