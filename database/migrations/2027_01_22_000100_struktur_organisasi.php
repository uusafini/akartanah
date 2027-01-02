<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Struktur organisasi: Cabang (Pusat + Cabang Cisaga), Divisi, Jabatan (jenjang J1–J5), Karyawan (+ jabatan rangkap).
 * Gudang, jurnal, uang masuk/keluar, dan aset diberi cabang agar laba rugi bisa per cabang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('name');
            $t->string('type', 20)->default('Cabang'); // Pusat | Cabang
            $t->json('functions')->nullable();          // produksi, penjualan, gudang, titik stok
            $t->text('address')->nullable();
            $t->string('phone', 30)->nullable();
            $t->unsignedBigInteger('head_employee_id')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('divisions', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('positions', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $t->string('level', 2);                       // J1..J5
            $t->foreignId('parent_id')->nullable()->constrained('positions')->nullOnDelete();
            $t->string('scope', 10)->default('pusat');   // pusat | cabang
            $t->text('duties')->nullable();
            $t->text('kpi')->nullable();
            $t->unsignedBigInteger('salary_min')->nullable();
            $t->unsignedBigInteger('salary_max')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name');
            $t->string('nickname')->nullable();
            $t->string('photo')->nullable();
            $t->text('nik')->nullable();            // terenkripsi
            $t->date('birth_date')->nullable();
            $t->string('gender', 10)->nullable();
            $t->text('address')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('emergency_name')->nullable();
            $t->string('emergency_phone', 30)->nullable();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $t->string('work_type', 20)->default('Bulanan'); // Bulanan | Harian | Borongan
            $t->string('contract', 20)->nullable();          // Tetap | PKWT | Harian lepas | Borongan
            $t->date('join_date')->nullable();
            $t->date('contract_end')->nullable();
            $t->string('status', 10)->default('Aktif');     // Aktif | Keluar
            $t->date('exit_date')->nullable();
            $t->string('exit_reason')->nullable();
            $t->string('ptkp', 5)->nullable();
            $t->text('npwp')->nullable();            // terenkripsi
            $t->boolean('bpjs_kes')->default(false);
            $t->boolean('bpjs_tk')->default(false);
            $t->string('bpjs_kes_no', 30)->nullable();
            $t->string('bpjs_tk_no', 30)->nullable();
            $t->string('bank_name', 50)->nullable();
            $t->text('bank_account')->nullable();    // terenkripsi
            $t->string('bank_holder')->nullable();
            $t->unsignedBigInteger('base_salary')->nullable();
            $t->unsignedBigInteger('allowance')->nullable();
            $t->unsignedBigInteger('daily_wage')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->json('documents')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('employee_position', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->foreignId('position_id')->constrained()->cascadeOnDelete();
            $t->unique(['employee_id', 'position_id']);
        });
        foreach (['warehouses', 'journals', 'cash_transactions', 'fixed_assets'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete());
        }

        $now = now();
        // Cabang
        $pusat = DB::table('branches')->insertGetId(['code' => 'PST', 'name' => 'Kantor Pusat', 'type' => 'Pusat', 'functions' => json_encode(['manajemen']),
            'address' => 'Cisaga, Ciamis', 'sort' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $cisaga = DB::table('branches')->insertGetId(['code' => 'CSG', 'name' => 'Cabang Cisaga', 'type' => 'Cabang', 'functions' => json_encode(['produksi', 'penjualan', 'gudang']),
            'address' => 'Cisaga, Ciamis', 'sort' => 2, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('warehouses')->update(['branch_id' => $cisaga]);
        DB::table('settings')->updateOrInsert(['key' => 'cabang_pusat'], ['value' => json_encode($pusat), 'updated_at' => $now, 'created_at' => $now]);

        // Divisi
        $div = [];
        foreach ([['PRD', 'Produk & Mutu'], ['PNJ', 'Penjualan & Kanal'], ['KNT', 'Konten & Kreatif'], ['OPS', 'Operasional & Gudang'], ['KEU', 'Keuangan & SDM']] as $i => [$k, $n]) {
            $div[$k] = DB::table('divisions')->insertGetId(['code' => $k, 'name' => $n, 'sort' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        // Jabatan: [kode, nama, divisi, jenjang, atasan, lingkup, uraian]
        $jab = [
            ['DIR', 'Direktur', null, 'J1', null, 'pusat', 'Menetapkan arah usaha, menyetujui harga, gaji, dan pembelian besar; mengawasi semua divisi dan cabang.'],
            ['KA-PRD', 'Kepala Produk & Mutu', 'PRD', 'J2', 'DIR', 'pusat', 'Mengembangkan formula dan produk, menjaga standar mutu dan Kartu Mutu, merencanakan produksi.'],
            ['KOR-PRD', 'Koordinator Produksi', 'PRD', 'J3', 'KA-PRD', 'pusat', 'Mengatur jadwal dan pelaksanaan produksi, mencatat pemakaian bahan dan hasil.'],
            ['OPR-PRD', 'Operator Produksi', 'PRD', 'J5', 'KOR-PRD', 'pusat', 'Mengolah, meracik, dan mengemas produk sesuai resep.'],
            ['QC', 'Staf QC / Kartu Mutu', 'PRD', 'J4', 'KA-PRD', 'pusat', 'Menguji batch (pH, EC, kadar air), mengisi Kartu Mutu, meluluskan atau menahan batch.'],
            ['KOR-BBT', 'Koordinator Pembibitan', 'PRD', 'J3', 'KA-PRD', 'pusat', 'Mengatur batch bibit, jadwal perawatan, dan panen.'],
            ['PRW-BBT', 'Perawat Bibit', 'PRD', 'J5', 'KOR-BBT', 'pusat', 'Menyiram, memupuk, menyapih, dan merawat bibit sesuai jadwal.'],
            ['KA-PNJ', 'Kepala Penjualan', 'PNJ', 'J2', 'DIR', 'pusat', 'Menetapkan target dan saluran penjualan, mengelola reseller dan pelanggan B2B.'],
            ['ADM-PSN', 'Admin Pesanan & CS WhatsApp', 'PNJ', 'J4', 'KA-PNJ', 'pusat', 'Melayani chat pelanggan, mencatat dan mengonfirmasi pesanan, memantau pengiriman.'],
            ['STF-MKT', 'Staf Marketplace & Website', 'PNJ', 'J4', 'KA-PNJ', 'pusat', 'Mengelola toko marketplace dan website: produk, stok tampil, promo.'],
            ['STF-RSL', 'Staf Reseller & B2B', 'PNJ', 'J4', 'KA-PNJ', 'pusat', 'Mencari dan melayani reseller serta pembeli curah.'],
            ['KA-KNT', 'Kepala Konten', 'KNT', 'J2', 'DIR', 'pusat', 'Merencanakan konten, artikel, dan kampanye; menjaga gaya merek.'],
            ['CRT', 'Content Creator', 'KNT', 'J4', 'KA-KNT', 'pusat', 'Membuat foto, video, dan tulisan untuk media sosial dan website.'],
            ['DSN', 'Desainer Visual', 'KNT', 'J4', 'KA-KNT', 'pusat', 'Mendesain kemasan, label, dan materi promosi.'],
            ['KA-OPS', 'Kepala Operasional', 'OPS', 'J2', 'DIR', 'pusat', 'Mengatur gudang, logistik, dan pembelian bahan; menjaga stok cukup.'],
            ['KOR-GDG', 'Koordinator Gudang & Logistik', 'OPS', 'J3', 'KA-OPS', 'pusat', 'Menerima barang, menyiapkan kiriman, menjaga kerapian dan akurasi stok.'],
            ['PCK', 'Packer / Kurir', 'OPS', 'J5', 'KOR-GDG', 'pusat', 'Mengemas dan mengantar pesanan.'],
            ['STF-BLI', 'Staf Pembelian', 'OPS', 'J4', 'KA-OPS', 'pusat', 'Memesan bahan ke pemasok dan mencatat nota pembelian.'],
            ['KA-KEU', 'Kepala Keuangan & SDM', 'KEU', 'J2', 'DIR', 'pusat', 'Mengelola kas, laporan keuangan, pajak, gaji, dan administrasi karyawan.'],
            ['ADM-KEU', 'Admin Keuangan', 'KEU', 'J4', 'KA-KEU', 'pusat', 'Mencatat uang masuk/keluar, tagihan, dan pembayaran.'],
            ['ADM-SDM', 'Admin SDM & Umum', 'KEU', 'J4', 'KA-KEU', 'pusat', 'Mencatat absensi, data karyawan, dan keperluan kantor.'],
            // Templat jabatan cabang
            ['KA-CAB', 'Kepala Cabang', null, 'J2', 'DIR', 'cabang', 'Memimpin operasional cabang: produksi, penjualan, gudang, kas, dan karyawan cabang; mengikuti standar divisi pusat.'],
            ['ADM-CAB', 'Admin Cabang', 'KEU', 'J4', 'KA-CAB', 'cabang', 'Pesanan, kas kecil, dan absensi cabang.'],
            ['KOR-PRD-CAB', 'Koordinator Produksi Cabang', 'PRD', 'J3', 'KA-CAB', 'cabang', 'Mengatur produksi cabang sesuai resep dan standar mutu pusat.'],
            ['KOR-GDG-CAB', 'Koordinator Gudang Cabang', 'OPS', 'J3', 'KA-CAB', 'cabang', 'Stok, penerimaan, dan pengiriman cabang.'],
            ['STF-PNJ-CAB', 'Staf Penjualan Cabang', 'PNJ', 'J4', 'KA-CAB', 'cabang', 'Melayani pembeli dan reseller di wilayah cabang.'],
            ['OPR-CAB', 'Operator / Packer Cabang', 'OPS', 'J5', 'KOR-GDG-CAB', 'cabang', 'Produksi, pengemasan, dan pengiriman di cabang.'],
        ];
        $id = [];
        foreach ($jab as $i => [$k, $n, $d, $lv, $atas, $lingkup, $tugas]) {
            $id[$k] = DB::table('positions')->insertGetId(['code' => $k, 'name' => $n, 'division_id' => $d ? $div[$d] : null, 'level' => $lv,
                'parent_id' => $atas ? $id[$atas] : null, 'scope' => $lingkup, 'duties' => $tugas, 'sort' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        // Jurnal lama: transaksi yang bersumber dari gudang (stok, pesanan, pembelian, produksi, bibit) → Cabang Cisaga; lainnya → Pusat
        $operasional = ['App\\Models\\StockMovement', 'App\\Models\\Order', 'App\\Models\\Purchase', 'App\\Models\\PurchasePayment', 'App\\Models\\Production', 'App\\Models\\NurseryBatch'];
        DB::table('journals')->whereIn('source_type', $operasional)->update(['branch_id' => $cisaga]);
        DB::table('journals')->whereNull('branch_id')->update(['branch_id' => $pusat]);
        DB::table('cash_transactions')->whereNull('branch_id')->update(['branch_id' => $pusat]);
        DB::table('fixed_assets')->whereNull('branch_id')->update(['branch_id' => $pusat]);

        // Izin SDM
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['sdm.lihat', 'sdm.ubah', 'sdm.gaji'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::query()->where('name', 'Owner')->first()?->givePermissionTo(['sdm.lihat', 'sdm.ubah', 'sdm.gaji']);
        Role::query()->where('name', 'Admin')->first()?->givePermissionTo(['sdm.lihat']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (['warehouses', 'journals', 'cash_transactions', 'fixed_assets'] as $tabel) {
            if (Schema::hasColumn($tabel, 'branch_id')) {
                Schema::table($tabel, fn (Blueprint $t) => $t->dropConstrainedForeignId('branch_id'));
            }
        }
        Schema::dropIfExists('employee_position');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('branches');
        DB::table('settings')->where('key', 'cabang_pusat')->delete();
        Permission::query()->whereIn('name', ['sdm.lihat', 'sdm.ubah', 'sdm.gaji'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
