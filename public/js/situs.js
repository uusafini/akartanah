// Interaksi kecil situs AkarTanah. Tanpa pustaka, dimuat dengan defer.
(function () {
    // Tombol buka/tutup panel (aria-controls), mis. "Cara baca angka"
    document.querySelectorAll('button[aria-controls]').forEach(function (b) {
        b.addEventListener('click', function () {
            var p = document.getElementById(b.getAttribute('aria-controls'));
            if (!p) return;
            var buka = b.getAttribute('aria-expanded') !== 'true';
            b.setAttribute('aria-expanded', buka ? 'true' : 'false');
            p.hidden = !buka;
        });
    });

    // Tab "Jenis tanaman / Masalah tanaman" di beranda
    document.querySelectorAll('[data-pilih]').forEach(function (s) {
        var tab = s.querySelectorAll('[role=tab]');
        tab.forEach(function (t) {
            t.addEventListener('click', function () {
                tab.forEach(function (x) { x.setAttribute('aria-selected', x === t ? 'true' : 'false'); });
                s.querySelector('.pk-t').hidden = t.dataset.v !== 't';
                s.querySelector('.pk-k').hidden = t.dataset.v !== 'k';
            });
        });
    });

    // Bagikan (pakai menu bagikan HP bila ada, atau salin tautan)
    document.querySelectorAll('[data-bagikan]').forEach(function (b) {
        b.addEventListener('click', function () {
            var url = b.dataset.bagikan || location.href, judul = b.dataset.judul || document.title;
            if (navigator.share) { navigator.share({ title: judul, url: url }).catch(function () {}); return; }
            if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { b.setAttribute('title', 'Tautan disalin'); });
        });
    });

    // Pilihan urutan di katalog langsung diterapkan
    document.querySelectorAll('select[data-kirim]').forEach(function (s) {
        s.addEventListener('change', function () { s.form.submit(); });
    });

    // Halaman produk: pilih varian, jumlah, dan pesan lewat WhatsApp
    var pv = document.querySelector('[data-varian]');
    if (pv) {
        var jumlah = 1;
        var rp = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };
        var pilih = function () { return pv.querySelector('input[name=varian]:checked'); };
        var perbarui = function () {
            var r = pilih(); if (!r) return;
            var d = r.dataset;
            var set = function (sel, fn) { document.querySelectorAll(sel).forEach(fn); };
            set('[data-harga]', function (e) { e.textContent = rp(d.harga); });
            set('[data-coret]', function (e) { e.textContent = d.coret || ''; });
            set('[data-coret-wrap]', function (e) { e.hidden = !d.coret; });
            set('[data-sku]', function (e) { e.textContent = d.sku; });
            set('[data-varian-nama]', function (e) { e.textContent = d.nama; });
            set('[data-jumlah-n]', function (e) { e.textContent = jumlah; });
            set('[data-total]', function (e) { e.textContent = rp(d.harga * jumlah); });
            var pesan = 'Halo AkarTanah, saya mau pesan:\n' + pv.dataset.nama + ' – ' + d.nama + '\nJumlah: ' + jumlah +
                '\nHarga: ' + rp(d.harga) + (jumlah > 1 ? ' (total ' + rp(d.harga * jumlah) + ')' : '') + '\n' + pv.dataset.url;
            set('[data-pesan]', function (e) { e.href = 'https://wa.me/' + pv.dataset.wa + '?text=' + encodeURIComponent(pesan); });
            if (d.gambar) set('[data-gambar-utama]', function (e) { e.src = d.gambar; });
        };
        pv.querySelectorAll('input[name=varian]').forEach(function (r) { r.addEventListener('change', perbarui); });
        pv.querySelectorAll('[data-jumlah]').forEach(function (b) {
            b.addEventListener('click', function () { jumlah = Math.max(1, Math.min(999, jumlah + Number(b.dataset.jumlah))); perbarui(); });
        });
    }

    // Penghitung foto galeri produk
    var gal = document.querySelector('[data-galeri]'), gn = document.querySelector('[data-galeri-n]');
    if (gal && gn) gal.addEventListener('scroll', function () { gn.textContent = Math.round(gal.scrollLeft / gal.clientWidth) + 1; }, { passive: true });

    // Tab lompat (mis. Profil: Tentang kami / Bantuan & kontak)
    document.querySelectorAll('.pf-tabs').forEach(function (g) {
        var t = g.querySelectorAll('a');
        t.forEach(function (a) { a.addEventListener('click', function () { t.forEach(function (x) { x.setAttribute('aria-selected', x === a ? 'true' : 'false'); }); }); });
    });

    // Salin teks (mis. alamat)
    document.querySelectorAll('[data-salin]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(b.dataset.salin).then(function () {
                var t = b.querySelector('span'); if (t) { var l = t.textContent; t.textContent = 'Tersalin'; setTimeout(function () { t.textContent = l; }, 1800); }
            });
        });
    });

    // Formulir yang dikirim lewat WhatsApp (mis. minta penawaran layanan)
    document.querySelectorAll('form[data-form-wa]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var label = { layanan: 'Jenis layanan', kota: 'Kota', luas: 'Luas / jenis ruang', tujuan: 'Tujuan' }, baris = ['Halo AkarTanah, saya mau minta penawaran layanan.'];
            new FormData(f).forEach(function (v, k) { if (String(v).trim()) baris.push((label[k] || k) + ': ' + v); });
            var nomor = document.documentElement.dataset.wa || '';
            window.open('https://wa.me/' + nomor + '?text=' + encodeURIComponent(baris.join('\n')), '_blank', 'noopener');
        });
    });
})();
