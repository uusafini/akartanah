<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Batch;
use App\Models\Category;
use App\Models\KbCategory;
use App\Models\KbItem;
use App\Models\News;
use App\Models\Page;
use App\Models\Persona;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Memindahkan data dari prototipe (database/seeders/data/*.json) ke database.
 * Aman dijalankan ulang: data dicocokkan lewat kode atau slug.
 */
class DataAwalSeeder extends Seeder
{
    private function data(string $nama): array
    {
        return json_decode(File::get(database_path("seeders/data/$nama.json")), true) ?? [];
    }

    public function run(): void
    {
        $this->salinMedia();

        DB::transaction(function () {
            $this->katalog();
            $this->konten();
            $this->chat();
            $this->operasional();
            $this->pengaturan();
        });
    }

    private function salinMedia(): void
    {
        foreach (File::files(database_path('seeders/media')) as $file) {
            $tujuan = 'media/'.$file->getFilename();
            if (! Storage::disk('public')->exists($tujuan)) {
                Storage::disk('public')->put($tujuan, File::get($file->getPathname()));
            }
        }
    }

    private function katalog(): void
    {
        $kategori = [];
        foreach ($this->data('categories') as $i => $c) {
            $kategori[$c['slug']] = Category::query()->updateOrCreate(
                ['slug' => $c['slug']],
                ['code' => $c['code'], 'name' => $c['name'], 'menu' => $c['menu'], 'sort' => $i + 1],
            )->id;
        }

        foreach ($this->data('products') as $p) {
            $produk = Product::query()->updateOrCreate(['code' => $p['code']], [
                'slug' => $p['slug'],
                'name' => $p['name'],
                'category_id' => $kategori[$p['category']] ?? null,
                'subcategory' => $p['subcategory'],
                'line' => $p['line'],
                'status' => $p['status'],
                'wave' => $p['wave'],
                'badge' => $p['badge'],
                'short_description' => $p['short_description'],
                'description' => $p['description'],
                'suitability' => $p['suitability'],
                'limitation' => $p['limitation'],
                'specs' => $p['specs'],
                'collections' => $p['collections'],
                'image' => $p['image'],
                'featured_rank' => self::UNGGULAN[$p['code']] ?? null,
            ]);
            foreach ($p['variants'] as $i => $v) {
                $produk->variants()->updateOrCreate(['sku' => $v['sku']], [
                    'name' => $v['name'],
                    'price' => $v['price'],
                    'image' => $v['image'],
                    'sort' => $i + 1,
                ]);
            }
        }
    }

    private function isiKhusus(string $slug): ?string
    {
        $file = database_path("seeders/data/artikel/{$slug}.html");

        return is_file($file) ? file_get_contents($file) : null;
    }

    private function ringkasanKhusus(string $slug): ?string
    {
        static $data = null;
        $data ??= json_decode((string) @file_get_contents(database_path('seeders/data/artikel/_ringkasan.json')), true) ?: [];
        $teks = $data[$slug] ?? null;

        return $teks ? \Illuminate\Support\Str::limit($teks, 155, '…') : null;
    }

    /** Lima produk awal di "Produk Terlaris" beranda (bisa diubah di Penjualan › Produk terlaris). */
    private const UNGGULAN = ['pg1' => 1, 'p1' => 2, 'p3' => 3, 'p52' => 4, 'p4' => 5];

    private function konten(): void
    {
        foreach ($this->data('articles') as $a) {
            Article::query()->updateOrCreate(['code' => $a['code']], [
                'slug' => $a['slug'],
                'title' => $a['title'],
                'pillar' => $a['pillar'] ?? null,
                'audience' => $a['audience'] ?? null,
                'author' => $a['author'] ?? 'Tim Agronomi AkarTanah',
                'excerpt' => $a['excerpt'] ?? null,
                'summary' => $a['summary'] ?? null,
                'checklist' => $a['checklist'] ?? [],
                'steps' => $a['steps'] ?? [],
                'note' => $a['note'] ?? null,
                'faq' => $a['faq'] ?? [],
                'references' => $a['references'] ?? [],
                'related_products' => $a['related_products'] ?? [],
                // Artikel bertata letak khusus: isi HTML lengkap ada di database/seeders/data/artikel/{slug}.html
                'body' => ! empty($a['custom_layout']) ? $this->isiKhusus($a['slug']) : null,
                'seo_description' => ! empty($a['custom_layout']) ? $this->ringkasanKhusus($a['slug']) : ($a['seo_description'] ?? null),
                'image' => $a['image'] ?? null,
                'status' => 'Terbit',
                'published_at' => $a['published_at'],
            ]);
        }

        foreach ($this->data('news') as $n) {
            News::query()->updateOrCreate(['slug' => $n['slug']], [
                'title' => $n['title'],
                'category' => $n['category'],
                'date' => $n['date'],
                'excerpt' => $n['excerpt'],
                'image' => $n['image'],
                'image_caption' => $n['image_caption'],
                'body' => $n['body'],
                'highlights' => $n['highlights'],
                'cta_target' => $n['cta_target'],
                'cta_label' => $n['cta_label'],
                'featured' => $n['featured'],
                'pinned' => $n['pinned'],
                // Kabar bawaan yang sudah lewat masa berlakunya langsung diarsipkan.
                'status' => str_contains($n['slug'], 'libur') ? 'Diarsipkan' : 'Terbit',
            ]);
        }

        foreach ($this->data('pages') as $pg) {
            Page::query()->updateOrCreate(['slug' => $pg['slug']], [
                'title' => $pg['title'],
                'eyebrow' => $pg['eyebrow'],
                'intro' => $pg['intro'],
                'summary' => $pg['summary'],
                'sections' => $pg['sections'],
                'is_legal' => true,
                'show_in_footer' => true,
                'status' => 'Terbit',
            ]);
        }

        // Testimoni bawaan prototipe belum punya izin tayang: disimpan tersembunyi sampai dikonfirmasi.
        foreach ($this->data('testimonials') as $i => $t) {
            Testimonial::query()->updateOrCreate(['name' => $t['name'], 'quote' => $t['quote']], [
                'city' => $t['city'],
                'role' => $t['role'],
                'story' => $t['story'] ?: null,
                'since' => $t['since'],
                'garden' => $t['garden'],
                'photo' => $t['photo'],
                'avatar' => $t['avatar'],
                'product_id' => Product::query()->where('code', $t['product'])->value('id'),
                'rating' => $t['rating'],
                'consent' => false,
                'status' => 'Sembunyi',
                'sort' => $i + 1,
                'internal_note' => 'Bawaan prototipe. Pastikan asli dan ada izin tayang sebelum ditampilkan.',
            ]);
        }
    }

    private function chat(): void
    {
        foreach ($this->data('personas') as $i => $p) {
            Persona::query()->updateOrCreate(['code' => $p['code']], [
                'name' => $p['name'],
                'role' => $p['role'],
                'nickname' => $p['nickname'],
                'intro' => $p['intro'],
                'focus' => $p['focus'],
                'whatsapp' => $p['whatsapp'],
                'photo' => $p['photo'],
                'is_active' => true,
                'sort' => $i + 1,
            ]);
        }

        $kategori = [
            'tentang' => ['Tentang AkarTanah', 'Profil, lokasi, lini produk, Kartu Mutu'],
            'produk' => ['Produk & pemakaian', 'Cara pakai, perawatan, kecocokan tanaman'],
            'pesan' => ['Pemesanan & pembayaran', 'Cara pesan, pembayaran, konfirmasi'],
            'kirim' => ['Pengiriman', 'Area, estimasi, ongkir'],
            'layanan' => ['Layanan jasa', 'Penataan balkon, workshop, smart garden'],
            'kemitraan' => ['Kemitraan & grosir', 'Reseller, partai, ekspor'],
            'kebijakan' => ['Kebijakan & garansi', 'Garansi, privasi, batasan klaim'],
            'istilah' => ['Istilah', 'Arti istilah yang sering ditanyakan'],
        ];
        $id = [];
        $urut = 0;
        foreach ($kategori as $slug => [$nama, $ket]) {
            $id[$slug] = KbCategory::query()->updateOrCreate(['slug' => $slug], ['name' => $nama, 'description' => $ket, 'sort' => ++$urut])->id;
        }

        $n = 0;
        foreach ($this->data('kb_lama') as $grup => $baris) {
            foreach ($baris as $teks) {
                $n++;
                $kat = $grup;
                if ($grup === 'tentang' && str_starts_with($teks, 'Pemesanan')) {
                    $kat = 'pesan';
                }
                if ($grup === 'tentang' && str_starts_with($teks, 'Pengiriman')) {
                    $kat = 'kirim';
                }
                KbItem::query()->updateOrCreate(['code' => sprintf('KB-%03d', $n)], [
                    'kb_category_id' => $id[$kat] ?? null,
                    'title' => Str::limit(Str::before($teks, ':') ?: $teks, 70, ''),
                    'type' => preg_match('/garansi|klaim|data pribadi|sertifikat|bukan nasihat/i', $teks) ? 'Kebijakan' : (preg_match('/Rp|harga/i', $teks) ? 'Harga & biaya' : 'Fakta'),
                    'answer' => $teks,
                    'follow_up' => preg_match('/klaim|garansi/i', $teks) ? 'klaim' : 'tidak',
                    'important' => (bool) preg_match('/sertifikat|garansi|Stok, ongkir/i', $teks),
                    'source' => 'Data awal prototipe',
                    'verified_at' => now()->toDateString(),
                    'status' => 'Aktif',
                ]);
            }
        }

        Setting::simpan('aturan_jawab', [
            'jawab' => [
                'Jawab hanya berdasarkan basis pengetahuan, katalog produk, dan artikel panduan. Bila tidak ada datanya, katakan terus terang dan tawarkan bantuan staf.',
                'Jangan mengarang harga, stok, ongkir, diskon, jadwal, atau nama orang.',
                'Jangan membuat klaim medis atau kesehatan, jangan menyebut sertifikasi SNI, ISO, atau halal, dan jangan menjanjikan hasil panen tertentu.',
            ],
            'eskalasi' => [
                'Keluhan serius, ancaman hukum, atau permintaan bicara dengan pimpinan',
                'Dugaan keracunan, luka, atau masalah kesehatan setelah memakai produk',
                'Harga grosir, minimum pesanan, dan diskon khusus',
            ],
            'tidak_tahu' => 'Maaf Kak, untuk hal itu saya belum punya informasi pastinya. Boleh saya hubungkan dengan admin AkarTanah lewat WhatsApp?',
        ]);
    }

    private function operasional(): void
    {
        Warehouse::query()->updateOrCreate(['code' => 'CSG'], ['name' => 'Gudang Cisaga', 'address' => 'Cisaga, Ciamis, Jawa Barat']);

        foreach ($this->data('batches') as $b) {
            $uji = collect($b['par'] ?? [])->keyBy(fn ($r) => Str::lower($r[0]));
            $angka = fn ($k) => isset($uji[$k]) ? (float) str_replace(',', '.', preg_replace('/[^0-9,\.]/', '', $uji[$k][1])) : null;
            Batch::query()->updateOrCreate(['code' => $b['code']], [
                'product_id' => Product::query()->where('code', $b['pid'] ?? null)->value('id'),
                'size' => $b['size'] ?? null,
                'origin' => $b['origin'] ?? null,
                'ph' => $angka('ph'),
                'ec' => $angka('ec'),
                'moisture' => $angka('kadar air'),
                'extra_tests' => collect($b['par'] ?? [])->map(fn ($u) => ['uji' => $u[0], 'hasil' => $u[1], 'batas' => $u[2] ?? '', 'metode' => $u[3] ?? ''])->all(),
                'timeline' => collect($b['tl'] ?? [])->map(fn ($x) => ['tanggal' => $x[0], 'kegiatan' => $x[1]])->all(),
                'produced_at' => $this->tanggalTeks($b['prodDate'] ?? null),
                'packed_at' => $this->tanggalTeks($b['packDate'] ?? null),
                'best_before' => $this->tanggalTeks($b['best'] ?? null),
                'tested_by' => 'Tim Mutu Cisaga',
                'status' => 'Lolos',
            ]);
        }
    }

    /** "24 November 2026" atau "November 2027" → Y-m-d. */
    private function tanggalTeks(?string $s): ?string
    {
        $bulan = ['januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6, 'juli' => 7,
            'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12];
        if (! $s || ! preg_match('/^(?:(\d{1,2})\s+)?([a-z]+)\s+(\d{4})$/i', trim($s), $m) || ! isset($bulan[strtolower($m[2])])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $m[3], $bulan[strtolower($m[2])], $m[1] ?: 1);
    }

    private function pengaturan(): void
    {
        $p = $this->data('penerbit');
        Setting::simpan('situs', [
            'nama' => 'AkarTanah',
            'badan_usaha' => $p['nama'] ?? null,
            'alamat' => $p['alamat'] ?? 'Cisaga, Ciamis, Jawa Barat',
            'whatsapp' => '6281229163929',
            'domain' => 'www.akartanah.com',
            'footer' => '© {tahun} AkarTanah • Dari Ciamis untuk rumah kota Indonesia',
        ]);
    }
}
