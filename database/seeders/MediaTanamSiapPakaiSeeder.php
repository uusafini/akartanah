<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Recipe;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Resep standar AkarTanah Potting Mix (media tanam siap pakai), berbasis volume:
 * 40% tanah gembur, 25% sekam bakar, 20% kompos/kascing matang, 15% cocopeat rendah EC,
 * ditambah kapur dolomit dan Trichoderma. Satu kali produksi = 500 liter campuran.
 *
 * Aman dijalankan berulang: php artisan db:seed --class=MediaTanamSiapPakaiSeeder
 * Harga bahan (HPP), upah, dan overhead sengaja tidak diisi: isi dari pembelian/opname dan di tab Biaya & HPP.
 */
class MediaTanamSiapPakaiSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['recipes' => ['duration_minutes', 'steps', 'material_per_unit', 'labor_people'], 'recipe_items' => ['role', 'percent', 'per_unit', 'loss_pct']] as $tabel => $kolom) {
            if (! Schema::hasColumns($tabel, $kolom)) {
                $this->command?->error('Database belum diperbarui. Jalankan dulu: php artisan migrate');

                return;
            }
        }

        DB::transaction(function () {
            $bb = fn (string $kode, string $nama, string $satuan, string $cat) => Item::query()->updateOrCreate(['code' => $kode], [
                'name' => $nama, 'type' => 'Bahan baku', 'procurement' => 'Beli', 'unit' => $satuan, 'is_active' => true, 'notes' => $cat,
            ]);
            $ko = fn (string $kode, string $nama, string $satuan, string $cat) => Item::query()->updateOrCreate(['code' => $kode], [
                'name' => $nama, 'type' => 'Komponen', 'procurement' => 'Beli', 'unit' => $satuan, 'is_active' => true, 'notes' => $cat,
            ]);

            // Bahan baku utama (dihitung per liter karena resep berbasis volume)
            $tanah = $bb('BB-TANAH-GEMBUR', 'Tanah gembur (topsoil)', 'liter', 'Fondasi fisik media dan pengikat unsur hara. Diayak sebelum dipakai.');
            $sekam = $bb('BB-SEKAM-BAKAR', 'Sekam bakar', 'liter', 'Menambah rongga udara (porositas), karbon, dan silika.');
            $kompos = $bb('BB-KOMPOS-KASCING', 'Kompos / kascing matang', 'liter', 'Sumber bahan organik dan mikroba baik. Harus matang: dingin, tidak berbau amonia, cokelat kehitaman.');
            $coco = $bb('BB-COCOPEAT-RENDAH-EC', 'Cocopeat rendah EC (sudah dicuci)', 'liter', 'Menahan kelembapan. EC idealnya < 0,5 mS/cm. Bisa diganti sekam mentah fermentasi.');
            // Bahan tambahan (di luar 100% komposisi)
            $dolomit = $bb('BB-KAPUR-DOLOMIT', 'Kapur dolomit', 'kg', 'Menjaga pH media mendekati netral (6,0–6,8) dan menambah kalsium serta magnesium.');
            $tricho = $bb('BB-TRICHODERMA', 'Agens hayati Trichoderma (bubuk)', 'kg', 'Jamur baik yang membantu menekan jamur penyebab busuk akar.');
            // Komponen kemasan
            $kantong5 = $ko('KO-KANTONG-05L', 'Kantong kemasan media 5 L', 'pcs', 'Kemasan Potting Mix 5 L.');
            $karung20 = $ko('KO-KARUNG-20L', 'Karung kemasan media 20 L', 'pcs', 'Kemasan Potting Mix 20 L.');
            $label = $ko('KO-LABEL-POTMIX', 'Label AkarTanah Potting Mix', 'lembar', 'Label produk dengan kolom nomor batch.');

            // Produk: AkarTanah Potting Mix (dari data awal). Varian 5 L dan 20 L diproduksi sendiri.
            $produk = Product::query()->where('code', 'AT-MT-POTMIX')->orWhere('slug', 'like', 'akartanah-potting-mix%')->first();
            if (! $produk) {
                $this->command?->warn('Produk AkarTanah Potting Mix tidak ditemukan; jalankan DataAwalSeeder lebih dulu.');

                return;
            }
            $produk->forceFill([
                'short_description' => 'Media tanam siap pakai untuk tanaman dalam pot: gembur, lembap, dan seimbang.',
                'description' => 'Racikan siap pakai dari tanah gembur, sekam bakar, kompos/kascing matang, dan cocopeat rendah EC, '
                    .'ditambah kapur dolomit dan agens hayati Trichoderma. Diperam 3–7 hari sebelum dikemas agar mikroba dan pH stabil. '
                    .'Cocok untuk tanaman hias, sayuran, dan tanaman buah dalam pot. Tinggal tuang, tanpa perlu meracik sendiri.',
                'specs' => [
                    ['label' => 'Komposisi (volume)', 'value' => 'Tanah gembur 40%, sekam bakar 25%, kompos/kascing 20%, cocopeat 15%'],
                    ['label' => 'Bahan tambahan', 'value' => 'Kapur dolomit, Trichoderma'],
                    ['label' => 'Target pH', 'value' => '6,0–6,8; hasil uji tercantum di Kartu Mutu setiap batch'],
                    ['label' => 'EC', 'value' => 'Tercantum di Kartu Mutu setiap batch'],
                ],
            ])->save();

            $varian = ProductVariant::query()->where('product_id', $produk->id)->with('item')->get()->keyBy(fn ($v) => str_contains($v->sku, '20L') ? '20' : '05');
            foreach (['05' => [5, $kantong5, 100], '20' => [20, $karung20, 25]] as $k => [$liter, $kemasan, $hasil]) {
                $v = $varian[$k] ?? null;
                if (! $v?->item) {
                    continue;
                }
                $v->item->forceFill(['type' => 'Produk', 'procurement' => 'Produksi', 'batch_line' => 'OR', 'batch_code' => 'PM'])->save();
                if ((int) $v->weight_gram === 0) {
                    // perkiraan berat untuk ongkir: ±0,55 kg per liter media lembap
                    $v->forceFill(['weight_gram' => (int) round($liter * 550)])->saveQuietly();
                }

                $resep = Recipe::query()->updateOrCreate(['item_id' => $v->item->id, 'name' => 'Resep standar 500 L'], [
                    'output_qty' => $hasil,
                    'material_per_unit' => $liter,
                    'material_unit' => 'liter',
                    'duration_minutes' => 330,
                    'is_default' => true,
                    'is_active' => true,
                    'steps' => $this->langkah($liter, $hasil),
                    'quality_check' => "Warna seragam cokelat gelap, tidak ada gumpalan, kerikil, atau plastik.\n"
                        ."Kelembapan 40–50%: dikepal terasa lembap, tidak meneteskan air, dan pecah saat disentuh.\n"
                        ."Tidak berbau amonia atau busuk; suhu tumpukan sudah dingin setelah pemeraman.\n"
                        ."pH 6,0–6,8 dan EC dicatat di Kartu Mutu batch.\n"
                        ."Isi per kemasan {$liter} L (takar dengan wadah yang sama).",
                    'notes' => "Pakai masker dan sarung tangan saat mengayak, menabur dolomit, dan Trichoderma.\n"
                        ."Simpan Trichoderma di tempat sejuk dan kering, ikuti petunjuk pada kemasannya. Aduk dolomit sampai rata lebih dulu, baru tabur Trichoderma.\n"
                        .'Angka susut adalah perkiraan awal; sesuaikan setelah beberapa kali produksi.',
                ]);

                $resep->components()->delete();
                $i = 0;
                foreach ([[$tanah, 40, 10], [$sekam, 25, 3], [$kompos, 20, 10], [$coco, 15, 3]] as [$item, $persen, $susut]) {
                    $resep->bahan()->create(['item_id' => $item->id, 'role' => 'bahan', 'percent' => $persen, 'loss_pct' => $susut, 'sort' => $i++]);
                }
                // Dolomit 1,5 kg dan Trichoderma 0,5 kg per 100 L campuran
                foreach ([[$dolomit, 0.015 * $liter, 0], [$tricho, 0.005 * $liter, 0], [$kemasan, 1, 1], [$label, 1, 2]] as [$item, $perUnit, $susut]) {
                    $resep->komponen()->create(['item_id' => $item->id, 'role' => 'komponen', 'per_unit' => round($perUnit, 3), 'loss_pct' => $susut, 'sort' => $i++]);
                }
                $resep->refresh()->save(); // hitung ulang jumlah per resep
            }
        });

        $this->command?->info('Resep standar AkarTanah Potting Mix (5 L dan 20 L) siap di Produksi › Resep.');
    }

    /** Langkah kerja untuk satu kali produksi 500 liter. */
    private function langkah(int $liter, int $hasil): array
    {
        return [
            ['judul' => 'Siapkan alat dan tempat', 'menit' => 15, 'cek' => false,
                'instruksi' => 'Bentangkan terpal atau siapkan lantai semen yang bersih dan teduh. Siapkan ayakan, sekop, ember takar 20 L, semprotan air, dan alat ukur pH/EC.'],
            ['judul' => 'Ayak tanah dan kompos/kascing', 'menit' => 60, 'cek' => false,
                'instruksi' => 'Ayak tanah gembur dan kompos/kascing. Buang kerikil, plastik, akar, dan gumpalan keras.'],
            ['judul' => 'Cek kematangan kompos dan EC cocopeat', 'menit' => 20, 'cek' => true,
                'instruksi' => "Kompos harus dingin, tidak berbau amonia/busuk, cokelat kehitaman.\nUkur EC cocopeat: di bawah 0,5 mS/cm. Bila lebih, bilas lagi dengan air bersih lalu tiriskan."],
            ['judul' => 'Takar bahan dengan ember yang sama', 'menit' => 30, 'cek' => true,
                'instruksi' => "Untuk 500 L (ember 20 L): tanah gembur 10 ember, sekam bakar 6¼ ember, kompos/kascing 5 ember, cocopeat 3¾ ember.\n"
                    .'Tambahkan cadangan susut sesuai lembar kerja (hasil ayakan berkurang).'],
            ['judul' => 'Campur bahan dasar', 'menit' => 45, 'cek' => false,
                'instruksi' => 'Hamparkan tanah gembur, taburkan sekam bakar dan cocopeat di atasnya, lalu aduk sampai ketiganya menyatu rata.'],
            ['judul' => 'Tambahkan kompos, dolomit, dan Trichoderma', 'menit' => 30, 'cek' => false,
                'instruksi' => 'Masukkan kompos/kascing, lalu taburkan kapur dolomit (7,5 kg per 500 L) dan aduk rata. Setelah itu taburkan Trichoderma (2,5 kg per 500 L). Aduk dari bawah ke atas sampai warna seragam dan tidak ada gumpalan.'],
            ['judul' => 'Atur kelembapan', 'menit' => 30, 'cek' => true,
                'instruksi' => 'Semprotkan air bersih (boleh larutan EM4/molase tipis) sambil diaduk sampai kelembapan 40–50%: dikepal terasa lembap, tidak meneteskan air, dan langsung pecah saat disentuh.'],
            ['judul' => 'Peram 3–7 hari', 'menit' => null, 'cek' => false,
                'instruksi' => 'Tutup tumpukan dengan terpal di tempat teduh selama 3–7 hari agar mikroba dan pH stabil. Balik tumpukan sekali di hari ke-3 bila memungkinkan.'],
            ['judul' => 'Uji mutu batch', 'menit' => 30, 'cek' => true,
                'instruksi' => 'Ambil contoh dari beberapa titik tumpukan. Ukur pH (target 6,0–6,8) dan EC, cek bau, suhu, dan kelembapan. Catat hasilnya di Batch & Kartu Mutu.'],
            ['judul' => "Kemas {$liter} L dan tempel label", 'menit' => 70, 'cek' => false,
                'instruksi' => "Takar {$liter} L per kemasan dengan wadah yang sama ({$hasil} kemasan per 500 L). Tutup rapat, tempel label, dan tulis nomor batch."],
        ];
    }
}
