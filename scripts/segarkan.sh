#!/usr/bin/env bash
# Jalankan lewat cPanel › Cron Jobs setelah mengubah .env (mis. APP_URL) atau mengunggah file baru:
#   bash $HOME/akartanah/scripts/segarkan.sh
# Membersihkan dan membangun ulang cache, lalu memastikan jalan pintas gambar (public/storage) ada.
# Hasil dicatat di akartanah/storage/logs/pasang.log. Hapus cron ini setelah tertulis SEGAR.
APP="$HOME/akartanah"
cd "$APP" || exit 1
TANDA="$APP/storage/app/segar-$(date +%Y%m%d%H%M)"
ls "$APP"/storage/app/segar-* >/dev/null 2>&1 && [ -n "$(find "$APP"/storage/app -maxdepth 1 -name 'segar-*' -mmin -10)" ] && exit 0
exec >>"$APP/storage/logs/pasang.log" 2>&1
echo "===== Segarkan $(date '+%Y-%m-%d %H:%M:%S') ====="
php artisan optimize:clear
[ -L public/storage ] || php artisan storage:link
php artisan migrate --force
php artisan optimize
php artisan filament:optimize || true
echo "APP_URL: $(php artisan tinker --execute='echo config("app.url");' 2>/dev/null) | APP_ENV: $(php artisan tinker --execute='echo app()->environment();' 2>/dev/null)"
rm -f "$APP"/storage/app/segar-*
touch "$TANDA"
echo "===== SEGAR ====="
