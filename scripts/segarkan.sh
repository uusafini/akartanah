#!/usr/bin/env bash
# Jalankan lewat cPanel › Cron Jobs setelah mengubah .env atau mengunggah file baru:
#   bash $HOME/akartanah/scripts/segarkan.sh
# Membersihkan dan membangun ulang cache, memastikan jalan pintas gambar (public/storage), lalu berhenti.
# Berjalan sekali bila ada file storage/app/segarkan-minta (ikut di setiap ZIP pembaruan; bisa juga dibuat manual
# lewat File Manager), atau bila .env / skrip ini lebih baru dari penyegaran terakhir. Hasil: storage/logs/pasang.log
APP="$HOME/akartanah"
cd "$APP" || exit 1
TANDA="$APP/storage/app/segar.done"
MINTA="$APP/storage/app/segarkan-minta"
if [ ! -f "$MINTA" ]; then
  [ -f "$TANDA" ] && [ "$TANDA" -nt "$0" ] && [ "$TANDA" -nt .env ] && exit 0
fi
rm -f "$MINTA"
mkdir -p storage/logs storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
exec >>"$APP/storage/logs/pasang.log" 2>&1
echo "===== Segarkan $(date '+%Y-%m-%d %H:%M:%S') ====="
php artisan optimize:clear

# Jalan pintas gambar dibuat dengan perintah shell (fungsi symlink PHP sering dimatikan di shared hosting)
if [ ! -L public/storage ] || [ ! -e public/storage ]; then
  rm -rf public/storage
  ln -s "$APP/storage/app/public" public/storage && echo "public/storage -> $APP/storage/app/public dibuat"
fi
# Gambar bawaan: salin lagi bila belum ada
mkdir -p storage/app/public/media
cp -n database/seeders/media/* storage/app/public/media/ 2>/dev/null
echo "Jumlah gambar di storage/app/public/media: $(ls storage/app/public/media | wc -l)"
ls -la public/ | grep storage

php artisan migrate --force
php artisan optimize
php artisan filament:optimize || true
echo "APP_URL: $(php artisan tinker --execute='echo config("app.url");' 2>/dev/null) | APP_ENV: $(php artisan tinker --execute='echo app()->environment();' 2>/dev/null)"
touch "$TANDA"
echo "===== SEGAR ====="
