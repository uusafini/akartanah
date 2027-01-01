// Membuat public/css/situs.css dari CSS prototipe, hanya menyisakan kelas yang dipakai di template situs.
// Jalankan: npm run css   (perlu setiap kali template di resources/views/situs diubah)
import { PurgeCSS } from 'purgecss';
import { readFileSync, writeFileSync } from 'node:fs';
import { execSync } from 'node:child_process';

const sumber = ['resources/css/situs-font.css', 'resources/css/situs-prototipe.css', 'resources/css/situs-tambahan.css']
    .map((f) => readFileSync(f, 'utf8')).join('\n')
    // PurgeCSS membuang aturan ":where(.space-y-4>…)" milik Tailwind; buka pembungkusnya agar tetap terbaca.
    .replace(/:where\((\.[^\s>{}()]+>:not\(:last-child\))\)/g, '$1');

const [hasil] = await new PurgeCSS().purge({
    content: ['resources/views/situs/**/*.blade.php', 'public/js/situs.js', 'config/situs.php', 'database/seeders/data/artikel/*.html'],
    css: [{ raw: sumber }],
    defaultExtractor: (isi) => isi.match(/[^<>"'`\s]*[^<>"'`\s:]/g) || [],
    keyframes: true,
    variables: false,
    fontFace: false,
    safelist: { standard: [/^html$/, /^body$/, /^:root$/], greedy: [/aria-/, /data-/, /hidden/] },
});

writeFileSync('storage/app/situs-purged.css', hasil.css);
execSync('npx csso storage/app/situs-purged.css -o public/css/situs.css --no-restructure');
const ukuran = readFileSync('public/css/situs.css').length;
console.log(`public/css/situs.css: ${(ukuran / 1024).toFixed(1)} KB`);
