# AkarTanah

Sistem web AkarTanah: situs publik, dashboard tim, katalog, konten, chat AI, dan operasional.
Dibangun dengan **Laravel 13 + Filament 4 + MySQL**, untuk dijalankan di shared hosting Rumahweb.

Dokumen acuan: audit prototipe dan rencana sistem (Claude Docs), dan prototipe React sebagai acuan tampilan.

## Isi tahap ini (Fase 1: fondasi)

- Dashboard Filament di `/admin`, bahasa Indonesia, mode terang/gelap.
- Peran dan izin tersimpan di database: Superadmin, Owner, Admin, Admin Online, Tim Konten, Staf
  (daftar di `app/Support/Izin.php`).
- Tabel inti: produk dan varian (harga angka), kategori, artikel/panduan, kabar, halaman statis,
  testimoni, popup promo, persona, basis pengetahuan, pelanggan, pesanan, batch dan hasil uji,
  gudang dan stok, pengaturan, log aktivitas.
- Data awal dari prototipe di `database/seeders/data` dan gambarnya di `database/seeders/media`:
  71 produk (126 varian), 14 kategori, 25 artikel, 6 kabar, 3 halaman hukum, 3 persona,
  23 item basis pengetahuan, 3 batch.
- Testimoni bawaan prototipe disimpan **tersembunyi** sampai ada izin tayang.
  Rating, jumlah terjual, dan ulasan contoh dari prototipe tidak diimpor.
- Cadangan database harian (`php artisan akartanah:backup`) dan skrip rilis `deploy.sh`.

## Situs publik (Fase 2)

Tampilan mengikuti prototipe (kolom HP 480 px, di desktop tampil di tengah). Semua isi dibaca dari database.

| Alamat | Isi |
|---|---|
| `/` | Beranda: topik, Seri Galuh + Kartu Mutu batch terbaru, promo aktif, produk pilihan, belanja per kebutuhan, panduan, testimoni berizin |
| `/katalog` | Katalog dengan kategori, koleksi, pencarian, urutan, halaman |
| `/produk/{slug}` | Detail produk: galeri, varian, jumlah, pesan via WhatsApp |
| `/panduan`, `/panduan/{slug}` | Panduan per topik dan halaman panduan |
| `/kabar`, `/kabar/{slug}` | Kabar AkarTanah |
| `/halaman/{slug}` | Privasi, disclaimer, garansi |
| `/profil`, `/layanan` | Profil dan layanan |
| `/batch/{kode}` | Kartu Mutu per batch |
| `/sitemap.xml`, `/robots.txt` | Untuk Google (robots hanya mengizinkan indeks bila `APP_ENV=production`) |

SEO dan kecepatan:
- Halaman dibuat di server (bukan JavaScript), dengan judul, deskripsi, canonical, Open Graph, dan data terstruktur
  (Organization, Product, HowTo, FAQPage, NewsArticle, BreadcrumbList).
- CSS hanya berisi kelas yang dipakai (sekitar 86 KB, ±18 KB setelah kompresi), JavaScript ±6 KB, huruf disimpan di server sendiri.
- Gambar di bawah layar dimuat belakangan (lazy), foto unggahan dashboard otomatis diperkecil maks. 1200 px.
- `public/.htaccess` mengaktifkan kompresi dan cache browser.

Mengubah tampilan: template ada di `resources/views/situs`. Setelah menambah kelas CSS baru di template,
jalankan sekali `npm install` lalu `npm run css` untuk membuat ulang `public/css/situs.css`. Gaya tambahan sendiri
ditulis di `resources/css/situs-tambahan.css`.

## Keranjang dan pesanan (Tahap 1)

- Keranjang disimpan di browser pengunjung (`localStorage`), jadi halaman tetap ringan. Harga selalu diambil ulang
  dari database; harga dari browser tidak pernah dipakai.
- Checkout tanpa akun: nama, nomor WhatsApp (kunci pelanggan), alamat, kota, kode pos opsional, catatan, dan
  persetujuan Kebijakan Privasi. Dibatasi 10 kiriman per menit per perangkat, ada jebakan anti-bot.
- Pesanan masuk dengan nomor `AT-YYMM-0001` dan status **Menunggu konfirmasi**. Pelanggan mendapat halaman status
  (tautan rahasia) dan tombol kirim rincian ke WhatsApp. Cek ulang lewat `/pesanan` (nomor pesanan + WhatsApp).
- Di dashboard: menu Pesanan memberi tanda jumlah pesanan baru. Buka pesanan, isi ongkir, **Simpan**, lalu
  **Kirim rincian ke WhatsApp** (berisi total, rekening, dan tautan status), lalu **Tandai menunggu bayar**.
- Rekening pembayaran, minimal belanja, dan kontak diatur di **Pengaturan › Pengaturan situs**.

### Produk Terlaris di beranda

Dipilih dan diurutkan tim di **Penjualan › Produk terlaris** (bagian dari strategi penjualan, bukan hitungan otomatis).
Atur judul bagian, label produk pertama, urutan produk (tombol naik/turun), dan varian yang ditampilkan.
Urutan yang sama dipakai untuk urutan "Disarankan" di katalog.

### Persediaan (Tahap 1: barang, stok, opname, pemasok)

Rancangan lengkap ada di dokumen "Rancangan Stok, Pembelian & Produksi AkarTanah". Tahap 1 menambahkan:

- **Persediaan › Barang**: semua yang berstok (bahan baku, kemasan, barang jadi beli/produksi, perlengkapan),
  satuan dasar, satuan beli (mis. 1 karung = 25 kg), stok minimum, pemasok utama, kode lini/produk untuk nomor batch.
  Aksi **Sesuaikan stok** (koreksi, rusak) dan **Pindah gudang**.
- **Persediaan › Stok**: stok per gudang, dicadangkan, tertahan uji, bisa dijual, keadaan, nilai stok.
- **Persediaan › Mutasi stok**: buku besar semua barang masuk/keluar. Mutasi tidak bisa diubah atau dihapus.
- **Persediaan › Opname**: hitung fisik per gudang; selisih dibukukan setelah disetujui Superadmin/Admin.
  Opname pertama dipakai untuk stok awal; kolom HPP awal mengisi harga pokok barang yang belum punya HPP.
- **Pembelian › Pemasok**: data pemasok.
- Varian produk terhubung ke satu barang jadi (kolom **Barang (stok)** di form produk) dan punya pilihan
  **Boleh pre-order saat habis**. Migrasi membuatkan barang untuk setiap varian, kecuali kategori Paket & Edukasi.
  Produk lini Seri Galuh otomatis berjenis "Barang jadi produksi"; periksa dan sesuaikan jenis barang lainnya.

Aturan: semua perubahan stok lewat `App\Support\Stok::catat()`. HPP rata-rata tertimbang bergerak per barang.
Stok tidak boleh minus kecuali Superadmin. Harga beli, HPP, dan nilai stok hanya terlihat oleh peran dengan izin
`pembelian.lihat` (Superadmin, Owner, Admin). Izin baru `pembelian.*` dan `produksi.*` ditambahkan oleh migrasi
tanpa mengubah izin lain.

### Pembelian (Tahap 2)

- **Pembelian › Pembelian**: nota pemasok (nomor otomatis PB-ymm-0001), gudang tujuan, nomor nota pemasok,
  jatuh tempo otomatis dari termin pemasok, baris barang dengan satuan beli, ongkir, biaya lain, diskon, PPN, foto nota
  (disimpan privat di `storage/app/private`).
- **Terima barang** (boleh sebagian) membukukan mutasi "Pembelian masuk" per baris. Harga pokok per satuan dasar =
  (nilai baris + bagian ongkir dan biaya lain − bagian diskon) ÷ (jumlah × isi satuan). PPN tidak masuk harga pokok.
  Setelah ada barang diterima, isi dan biaya nota terkunci.
- **Catat pembayaran** (cicilan atau lunas, bukti bayar). Status bayar dan sisa dihitung dari pembayaran.
- Tab **Belum diterima** dan **Hutang** (menu Hutang, urut jatuh tempo). Lencana merah di menu Pembelian =
  hutang jatuh tempo dalam 7 hari; ringkasan dashboard ikut menampilkannya.
- **Riwayat pembelian** per barang (harga per pemasok) dan per pemasok.
- Staf gudang (`stok.ubah`) bisa membuka daftar pembelian dan menekan Terima barang, tanpa melihat harga dan tanpa
  membuka atau mengubah nota.

### Produksi (Tahap 3)

- **Produksi › Resep**: barang hasil (cara pengadaan Produksi atau Beli & produksi), hasil per resep, perkiraan
  susut, biaya tambahan per resep, komponen (bahan, kemasan) dalam satuan dasar. Perkiraan HPP dari HPP bahan saat ini.
- **Produksi & mutu › Produksi**: Rencana → **Mulai produksi** → **Selesaikan**.
  - Rencana: pilih resep dan target; kebutuhan bahan dihitung dan dibandingkan dengan stok gudang.
  - Mulai: bila barang hasil punya kode lini dan kode produk (di menu Barang), batch Kartu Mutu dibuat otomatis
    (mis. GL-CP-2701-01, status Menunggu uji).
  - Selesai: isi hasil nyata dan bahan terpakai. Bahan keluar ("Pakai produksi"), hasil masuk ("Hasil produksi")
    dengan HPP = (Σ terpakai × HPP bahan + biaya tambahan) ÷ hasil nyata. Stok hanya bergerak di langkah ini.
  - Hasil dengan batch **tertahan** (kolom "Tertahan uji" di Stok) sampai status batch diubah ke **Lolos**;
    bila status batch kembali ke selain Lolos, stok ditahan lagi.
- Produk Seri Galuh dikenali dari koleksi `seri-galuh`; migrasi `2027_01_09_000200` memperbaiki jenis barangnya.

### Penjualan dan laporan (Tahap 4)

- Saklar **Pengaturan Situs › Persediaan dan penjualan › Hubungkan stok ke penjualan** (bawaan mati). Nyalakan setelah
  stok awal diisi lewat Opname. Selama mati, website dan pesanan berjalan seperti sebelumnya.
- Bila menyala:
  - Website menampilkan **Tersedia / Sisa sedikit / Habis / Pre-order** per varian (tanpa angka), kartu katalog menandai
    produk yang semua variannya habis, tombol beli nonaktif untuk varian habis kecuali varian **Boleh pre-order**.
  - Keranjang dan checkout menolak jumlah yang melebihi stok (kecuali pre-order). Promo hanya bisa dibeli bila isinya tersedia.
  - Pesanan: stok **dicadangkan** saat status Menunggu bayar / Dibayar / Dikemas, **keluar** (mutasi "Penjualan", HPP
    disimpan per baris) saat Dikirim / Selesai, dan kembali (**Batal jual**) atau cadangan dilepas saat Dibatalkan atau
    dihapus. Perubahan isi pesanan ikut menyesuaikan cadangan. Stok kurang = simpan dibatalkan dengan pesan jelas
    (Superadmin boleh). Gudang pengirim dipilih di form pesanan.
- **Isi paket**: varian tanpa barang (kategori Paket & Edukasi) bisa diberi isi paket di form produk; stok paket dihitung
  dari isinya dan stok isinya berkurang saat paket dikirim. Varian tanpa barang dan tanpa isi tidak dilacak.
- **Persediaan › Laporan**: nilai persediaan, laba kotor per bulan (omzet − HPP pesanan yang dikirim), hutang, stok
  menipis, margin per varian, dan unduhan CSV (dibuka di Excel): stok, mutasi bulan terpilih, margin. Angka uang hanya
  untuk Superadmin, Owner, Admin.
- Inti logika: `App\Support\Ketersediaan` (ketersediaan varian) dan `App\Support\PenjualanStok` (sinkron stok–pesanan).

### Cek Batch & QR Kartu Mutu

Halaman `/batch` bisa memindai QR dari kamera HP, membaca QR dari foto, atau menerima nomor batch yang diketik.
Datanya dari **Gudang & mutu › Batch & Kartu Mutu**: tanggal produksi dan kemas, terbaik dipakai sebelum, asal bahan,
daftar uji, dan perjalanan batch. Hasil uji hanya tampil ke pembeli bila status batch **Lolos**.

Tombol **QR kemasan** di daftar batch dan halaman ubah batch membuat QR berisi `APP_URL/batch/KODE` untuk dicetak.
Buat QR untuk cetak dari situs online (`APP_URL=https://www.akartanah.com`), bukan dari komputer lokal.
Kamera hanya bisa dibuka di `https` atau `localhost`. Saat dicoba dari HP lewat jaringan lokal (`http://192.168…`),
pakai tombol **Pakai foto QR**.

### Hasil kerja (galeri di halaman Layanan)

Diatur di **Konten › Hasil kerja (Layanan)**. Setiap proyek punya foto, judul, label, jenis tempat dan kota, durasi,
serta kutipan klien. Saat pengunjung mengetuk foto, kartu informasi terbuka dan bisa digeser ke proyek lain.
Urutan diatur dengan menyeret baris di daftar. Kutipan hanya tampil bila "izin tayang" dinyalakan.

14 proyek contoh dari prototipe diisi dengan `php artisan db:seed --class=ProyekSeeder`. Semuanya ditandai
**Data contoh**: tampil di komputer lokal, tetapi otomatis tersembunyi di situs online (`APP_ENV=production`)
sampai diganti dengan proyek asli dan tanda "Data contoh" dimatikan.

### Promo khusus (kartu promo di beranda)

Diatur di **Penjualan › Promo khusus** (Superadmin; Owner hanya melihat). Pilih satu produk atau beberapa varian
sekaligus sebagai paket, isi harga promo, jadwal mulai/berakhir, kuota, dan maksimal per pesanan.
- Harga normal dan label **HEMAT xx%** dihitung otomatis dari harga varian saat ini, jadi harga coret selalu jujur.
  Harga promo harus lebih rendah dari harga normal.
- Kartu di beranda menampilkan promo "Aktif" yang sedang berlaku dengan urutan terkecil, lengkap dengan hitung mundur.
  Tombol **Pesan** memasukkan paket ke keranjang.
- Saat checkout, server memeriksa ulang jadwal, kuota (dikunci agar tidak terlampaui), dan batas per pesanan.
  Di pesanan, isi paket tercatat per varian dengan harga normal, lalu selisihnya masuk sebagai **Diskon promo**.

Belum ada: ongkir otomatis (Tahap 2), pembayaran online Midtrans (Tahap 3), dan chat AI.

Artikel bertata letak khusus (13 artikel dari prototipe, mis. *Cocopeat Adalah*, *Daun Menguning*, *Kutu Putih*)
disimpan sebagai HTML di kolom `body`; sumbernya di `database/seeders/data/artikel`. Database yang sudah berjalan
cukup diisi dengan `php artisan akartanah:artikel-khusus` (tidak menghapus data lain). Teksnya bisa diubah di
dashboard: Artikel › buka artikel › bagian "Isi HTML".

## Menjalankan di laptop

Butuh PHP 8.3+, Composer, dan Node (opsional). Cara termudah: **Laragon** (Windows) atau **Herd** (Mac).

```bash
git clone https://github.com/uusafini/akartanah.git
cd akartanah
composer install
cp .env.example .env
php artisan key:generate
# isi ADMIN_EMAIL dan ADMIN_PASSWORD di .env
touch database/database.sqlite        # atau atur DB_* ke MySQL lokal
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Buka http://127.0.0.1:8000/admin (alamat harus sama persis dengan APP_URL di .env, agar gambar tampil) dan masuk dengan email dan kata sandi dari `.env`.

## Memasang di Rumahweb (shared hosting)

Syarat paket: SSH/Terminal (shared hosting Rumahweb paket Medium, Large, atau Cloud Hosting), PHP 8.3+, MySQL.
SSH Rumahweb memakai port 2223: `ssh usercpanel@akartanah.com -p 2223`, atau menu **Terminal** di cPanel.

1. **Database**: cPanel › Manage My Databases (MySQL Databases): buat database dan user, tambahkan user ke database
   dengan **All Privileges**.
2. **PHP**: cPanel › Select PHP Version: pilih 8.3 (atau 8.4), aktifkan ekstensi `pdo_mysql`, `mbstring`, `intl`,
   `gd`, `zip`, `fileinfo`, `bcmath`, `xmlreader`, `dom`. Cek di Terminal: `php -v` dan `php -m`.
3. **Ambil kode** (di luar `public_html`):
   ```bash
   cd ~
   git clone https://github.com/uusafini/akartanah.git
   cd akartanah
   composer install --no-dev --optimize-autoloader
   cp .env.hosting.example .env
   php artisan key:generate
   nano .env        # isi DB_DATABASE, DB_USERNAME, DB_PASSWORD, ADMIN_PASSWORD
   ```
   Bila `composer` tidak ada: `curl -sS https://getcomposer.org/installer | php` lalu pakai `php composer.phar install …`.
   Bila composer gagal di tahap script (fungsi `proc_open` dinonaktifkan): ulangi dengan `--no-scripts`, lalu
   `php artisan package:discover` dan `php artisan filament:upgrade`.
4. **Isi database**: `php artisan migrate --seed --force` lalu `php artisan storage:link`.
5. **Arahkan domain utama ke folder `public`** (cPanel tidak bisa mengubah document root domain utama):
   ```bash
   cd ~
   mv public_html public_html_lama
   ln -s ~/akartanah/public ~/public_html
   ```
   Untuk addon domain atau subdomain, cukup ubah *Document Root* di cPanel › Domains menjadi `akartanah/public`.
6. **Cache**: `php artisan optimize` dan `php artisan filament:optimize`.
7. **Cron tiap menit** (cPanel › Cron Jobs): `cd ~/akartanah && php artisan schedule:run >> /dev/null 2>&1`
8. **SSL**: cPanel › SSL/TLS Status › Run AutoSSL.

Rilis berikutnya: `cd ~/akartanah && bash deploy.sh` (menarik kode terbaru, migrasi, dan membersihkan cache).

### Tanpa SSH (paket tanpa Terminal, mis. Unlimited S)

1. Siapkan database dan versi PHP seperti langkah 1–2 di atas.
2. Unggah `akartanah-hosting.zip` (sudah berisi `vendor`) lewat cPanel › File Manager ke folder home (sejajar
   `public_html`, bukan di dalamnya), lalu **Extract**. Hasilnya folder `~/akartanah`.
3. Di File Manager, salin `akartanah/.env.hosting.example` menjadi `akartanah/.env`, lalu **Edit** dan isi data database
   serta `ADMIN_PASSWORD`.
4. cPanel › Cron Jobs › tambah cron **setiap menit** dengan perintah
   `bash $HOME/akartanah/scripts/pasang-hosting.sh`. Skrip membuat APP_KEY, migrasi dan isi database, storage link,
   mengganti `public_html` dengan jalan pintas ke `akartanah/public` (isi lama disimpan sebagai `public_html_lama_…`),
   dan cache. Tunggu 2–3 menit, cek `akartanah/storage/logs/pasang.log` sampai tertulis SELESAI, lalu hapus cron itu.
5. Tambahkan cron tetap setiap menit: `cd $HOME/akartanah && php artisan schedule:run >> /dev/null 2>&1`.
6. cPanel › SSL/TLS Status › Run AutoSSL.


## Aturan konten yang dijaga sistem

- Tanpa klaim SNI, ISO, atau halal sebelum bersertifikat; tanpa klaim medis.
- Format harga "Rp 12.000" di tampilan; di database harga disimpan sebagai angka.
- Testimoni hanya tampil bila izin tayang dicentang.
- Tim Konten hanya bisa menyimpan draf atau mengirim untuk ditinjau; Admin/Superadmin menerbitkan.

## Keamanan

- Jangan simpan `.env` di Git (sudah diabaikan).
- Ganti kata sandi Superadmin setelah login pertama.
- Sebelum pembayaran online diaktifkan, minta developer berpengalaman meninjau keamanan.

## Ongkir otomatis (RajaOngkir)

Checkout bisa menghitung ongkir langsung lewat RajaOngkir API V2 (Komerce).

1. Daftar di https://collaborator.komerce.id, lalu Developer › Settings › Api Key › baris **Shipping Cost** › Show Key.
2. Login sebagai **Superadmin** › Pengaturan situs › Ongkir otomatis › **Kunci API RajaOngkir**: tempel kunci, Simpan. Kunci disimpan terenkripsi (APP_KEY) di tabel settings, kunci `integrasi`, dan hanya tampil untuk Superadmin (empat karakter terakhir saja). Bila APP_KEY diganti, isi ulang kuncinya.
   Cadangan: `RAJAONGKIR_KEY` di `.env` dipakai bila kunci di pengaturan kosong.
3. Klik *Cek koneksi*, pilih kecamatan gudang (mis. Cisaga), centang kurir, nyalakan.
4. Isi **berat (gram)** tiap varian di data produk. Varian tanpa berat memakai "berat bawaan".

Alur: pelanggan mengetik kecamatan/kelurahan/kode pos → memilih kurir → total tampil. Saat pesanan dikirim, server menghitung ulang ongkir ke RajaOngkir (harga dari browser tidak dipakai). Bila pengaturan "langsung Menunggu bayar" menyala, pesanan langsung berstatus *Menunggu bayar* dan stok dicadangkan (bila stok terhubung).
Bila kunci kosong, fitur mati, atau RajaOngkir gangguan, checkout kembali ke cara lama: pelanggan mengisi kota, admin mengonfirmasi ongkir lewat WhatsApp.
Hasil pencarian tujuan di-cache 7 hari dan tarif 6 jam agar hemat kuota.

## Popup promo

- Isi di Dashboard › Konten › **Popup promo**. Hanya status *Aktif* yang tampil, sesuai tanggal, hari, dan jam (WIB). Bila beberapa berlaku, prioritas terkecil didahulukan.
- Kapan muncul: Pengaturan situs › **Popup promo** (pengunjung diam X detik, atau X detik sejak dibuka; bawaan 15 detik). Tiap popup bisa punya waktu tunggu sendiri.
- Frekuensi per pengunjung: sekali per kunjungan, sekali per hari, sekali saja, atau setiap kali. Pengunjung juga bisa centang "Jangan tampilkan lagi hari ini".
- Tampil di beranda, katalog, produk, panduan, kabar, layanan, profil, dan pencarian. Tidak tampil di keranjang, checkout, status pesanan, cek batch, dan halaman legal.
- Tombol **Pratinjau** membuka beranda dengan popup langsung tampil (juga untuk Draf), hanya untuk tim yang login, tanpa memengaruhi hitungan frekuensi.
- Harga coret wajib lebih tinggi dari harga promo dan harus harga normal yang benar-benar berlaku.

## Tampilan dashboard

- Halaman Produk, Artikel, Kabar, Testimoni, Hasil kerja, Popup promo, Pelanggan, Pengguna, dan Barang punya tombol **Daftar / Kartu** di kiri kotak Cari. Pilihan disimpan per pengguna (kolom `users.preferences`). Di HP, bawaannya Kartu.
- Isi kartu diatur di `Resource::kartu($record)`; tampilannya di `resources/views/filament/tabel/kartu.blade.php`, gaya di `public/css/akartanah.css` (awalan `atd-`).
- Gambar tabel/kartu memakai thumbnail WebP (`App\Support\Gambar::kecil`), dibuat sekali di `storage/app/public/kecil/`.
- Huruf dan foto profil inisial dari server sendiri (tanpa fonts.bunny.net / ui-avatars.com).
- Menu: 6 grup (Gudang = persediaan, pembelian, produksi). Lencana hanya untuk yang perlu tindakan. Pencarian global: produk, pesanan, pelanggan, artikel, barang.
- Formulir Produk, Artikel, Kabar, Pembelian memakai tab; tombol Simpan menempel di bawah; peringatan bila meninggalkan halaman dengan perubahan belum disimpan.
- Kode produk lama dari data awal dirapikan otomatis (`App\Support\KodeProduk`), termasuk tautan produk terkait di artikel.

## Medsos

Pengaturan › **Medsos** menyimpan akun media sosial perusahaan (tabel `social_accounts`): platform, username, tautan, nama tampilan, keterangan internal, aktif, tampil di website, urutan. Tautan terisi otomatis dari username untuk platform yang dikenal. Untuk website tersedia `SocialAccount::untukSitus()` (hanya akun aktif dan "tampil di website", di-cache 10 menit).

## Jenis barang dan resep

- Jenis barang: **Bahan baku** (dicampur/diolah, mis. sekam bakar, cocopeat, tanah), **Komponen** (kemasan, label, stiker), **Produk** (dijual; cara pengadaan Beli atau Produksi).
- Resep (Produksi › Resep) punya 4 tab: Resep, Bahan & komponen (dengan **susut %** per baris: kebutuhan = bersih ÷ (1 − susut)), Biaya & HPP (jumlah orang × upah + overhead per produksi, rincian HPP), Cara produksi (langkah kerja, waktu, titik cek mutu, standar hasil). Produksi › (buka produksi) › **Cetak lembar kerja** menghasilkan lembar A4 berisi kebutuhan bahan, langkah kerja berkotak centang, dan kolom paraf.
- Bahan baku ditulis sebagai **komposisi %** dari "bahan per 1 unit hasil" (total harus 100%, satuan bahan sama), komponen ditulis **per unit hasil**. Jumlah per resep dan kebutuhan produksi dihitung otomatis. Contoh: 100 kemasan media tanam 5 kg dengan sekam 25% / cocopeat 25% / tanah 50% → 125 / 125 / 250 kg, kemasan 100 pcs, label 100 lembar.
- Saran harga jual (tab Biaya & HPP di resep, dan bagian Harga & margin di produk): per saluran dari Pengaturan situs › **Harga jual**. Langsung/marketplace: harga = (HPP + biaya per pesanan) ÷ (1 − target margin − potongan). Reseller: harga website × (1 − diskon), dicek terhadap margin minimum. Dibulatkan berakhiran 900 (bisa diubah).
