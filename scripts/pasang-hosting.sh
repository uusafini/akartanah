#!/usr/bin/env bash
# Pemasangan pertama di hosting TANPA SSH. Dijalankan sekali lewat cPanel › Cron Jobs:
#   bash $HOME/akartanah/scripts/pasang-hosting.sh
# Aman bila terjalankan berkali-kali: setelah berhasil, skrip berhenti sendiri (file penanda storage/app/terpasang).
# Hasilnya dicatat di akartanah/storage/logs/pasang.log (buka lewat File Manager).

APP="$HOME/akartanah"
LOG="$APP/storage/logs/pasang.log"
TANDA="$APP/storage/app/terpasang"
KUNCI="$APP/storage/app/pasang.lock"

# Folder kerja Laravel (kadang tidak ikut terbentuk saat ekstrak ZIP di File Manager)
mkdir -p "$APP/storage/logs" "$APP/storage/app/public" "$APP/storage/app/private" \
  "$APP/storage/framework/cache/data" "$APP/storage/framework/sessions" "$APP/storage/framework/views" \
  "$APP/bootstrap/cache"
[ -f "$TANDA" ] && exit 0
[ -f "$KUNCI" ] && exit 0
touch "$KUNCI"
exec >>"$LOG" 2>&1
echo "===== Mulai $(date '+%Y-%m-%d %H:%M:%S') ====="
cd "$APP" || { echo "Folder $APP tidak ditemukan"; rm -f "$KUNCI"; exit 1; }

# Pakai "php" (versi pilihan di cPanel › Select PHP Version); cari versi lain hanya bila di bawah 8.3
PHP="php"
if ! $PHP -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
  for p in /usr/local/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php; do
    if [ -x "$p" ] && "$p" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then PHP="$p"; break; fi
  done
fi
echo "PHP: $PHP ($($PHP -r 'echo PHP_VERSION;'))"

gagal() { echo "GAGAL: $1"; rm -f "$KUNCI"; exit 1; }

case "$APP" in *public_html*) gagal "Folder aplikasi tidak boleh di dalam public_html.";; esac
[ -f vendor/autoload.php ] || gagal "Folder vendor tidak lengkap. Ekstrak ulang akartanah-hosting.zip."
[ -d vendor/filament ] || gagal "Folder vendor/filament tidak ada. Ekstrak ulang akartanah-hosting.zip."
[ -f .env ] || gagal "File .env belum ada. Salin .env.hosting.example menjadi .env lalu isi datanya."
grep -q '=<' .env && gagal ".env masih berisi contoh (<...>). Isi data database dan ADMIN_PASSWORD dulu."
$PHP -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || gagal "PHP minimal 8.3. Pilih versi di cPanel › Select PHP Version."
for ext in pdo_mysql mbstring intl zip fileinfo; do
  $PHP -m | grep -qi "^$ext$" || gagal "Ekstensi PHP $ext belum aktif (cPanel › Select PHP Version › Extensions)."
done

if ! grep -q '^APP_KEY=base64' .env; then
  $PHP artisan key:generate --force || gagal "key:generate"
fi
$PHP artisan config:clear
$PHP artisan migrate --force || gagal "migrate (periksa data database di .env)"
if [ ! -f "$APP/storage/app/sudah-seed" ]; then
  $PHP artisan db:seed --force || gagal "db:seed"
  touch "$APP/storage/app/sudah-seed"
fi
# Jalan pintas gambar lewat shell (fungsi symlink PHP sering dimatikan di shared hosting)
if [ ! -L public/storage ] || [ ! -e public/storage ]; then
  rm -rf public/storage
  ln -s "$APP/storage/app/public" public/storage && echo "public/storage dibuat"
fi
mkdir -p storage/app/public/media && cp -n database/seeders/media/* storage/app/public/media/ 2>/dev/null

# Arahkan domain utama: public_html menjadi jalan pintas ke akartanah/public (isi lama disimpan, tidak dihapus)
if [ ! -L "$HOME/public_html" ]; then
  if [ -d "$HOME/public_html" ]; then
    mv "$HOME/public_html" "$HOME/public_html_lama_$(date +%Y%m%d%H%M)" || gagal "memindahkan public_html lama"
  fi
  ln -s "$APP/public" "$HOME/public_html" || gagal "membuat jalan pintas public_html"
  echo "public_html sekarang menunjuk ke $APP/public"
fi

$PHP artisan optimize || true
$PHP artisan filament:optimize || true
touch "$TANDA"
rm -f "$KUNCI"
echo "===== SELESAI $(date '+%Y-%m-%d %H:%M:%S'). Hapus cron pemasangan ini di cPanel. ====="
