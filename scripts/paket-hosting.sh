#!/usr/bin/env bash
# Membuat akartanah-hosting.zip berisi aplikasi siap unggah (termasuk folder vendor),
# untuk hosting tanpa SSH. Jalankan di Mac dari folder proyek: bash scripts/paket-hosting.sh
set -euo pipefail
cd "$(dirname "$0")/.."
ROOT="$(pwd)"
OUT="$ROOT/../akartanah-hosting.zip"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

echo "1/3 Menyalin kode dari Git (tanpa .env dan file lokal)..."
git archive HEAD | tar -x -C "$TMP"

echo "2/3 Memasang paket PHP untuk produksi..."
cd "$TMP"
CACHE_STORE=array DB_CONNECTION=sqlite DB_DATABASE=":memory:" \
  composer install --no-dev --optimize-autoloader --no-interaction --quiet

echo "3/3 Membuat zip..."
rm -f "$OUT"
zip -rqy "$OUT" . -x "node_modules/*" ".git/*" "tests/*"
echo "Selesai: $OUT ($(du -h "$OUT" | cut -f1))"
