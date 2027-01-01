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

    // ================= Keranjang (disimpan di browser; harga selalu dicek ulang di server) =================
    var KUNCI = 'at:keranjang';
    var K = {
        isi: function () { try { var d = JSON.parse(localStorage.getItem(KUNCI) || '[]'); return Array.isArray(d) ? d.filter(function (x) { return x && x.v > 0 && x.q > 0; }) : []; } catch (e) { return []; } },
        simpan: function (d) { try { localStorage.setItem(KUNCI, JSON.stringify(d)); } catch (e) {} K.lencana(); },
        tambah: function (v, q) { var d = K.isi(), x = d.find(function (i) { return i.v == v; }); if (x) x.q = Math.min(999, x.q + q); else d.push({ v: Number(v), q: q }); K.simpan(d); },
        ubah: function (v, q) { var d = K.isi().map(function (i) { if (i.v == v) i.q = Math.max(1, Math.min(999, q)); return i; }); K.simpan(d); },
        hapus: function (v) { K.simpan(K.isi().filter(function (i) { return i.v != v; })); },
        kosongkan: function () { K.simpan([]); },
        jumlah: function () { return K.isi().reduce(function (a, i) { return a + i.q; }, 0); },
        lencana: function () {
            var n = K.jumlah();
            document.querySelectorAll('[data-keranjang-n]').forEach(function (e) { e.textContent = n > 99 ? '99+' : n; e.hidden = n === 0; });
        }
    };
    window.AkarKeranjang = K;
    var rp = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };
    var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var kabar = function (teks, tautan) {
        var t = document.getElementById('at-kabar');
        if (!t) { t = document.createElement('div'); t.id = 'at-kabar'; t.setAttribute('role', 'status'); t.setAttribute('aria-live', 'polite'); document.body.appendChild(t); }
        t.innerHTML = esc(teks) + (tautan ? ' <a href="' + tautan + '">Lihat keranjang</a>' : '');
        t.className = 'on'; clearTimeout(t._w); t._w = setTimeout(function () { t.className = ''; }, 2600);
    };
    K.lencana();
    window.addEventListener('storage', function (e) { if (e.key === KUNCI) K.lencana(); });

    // Tombol + di kartu produk (produk dengan satu varian)
    document.querySelectorAll('[data-tambah]').forEach(function (b) {
        b.addEventListener('click', function (e) { e.preventDefault(); K.tambah(b.dataset.tambah, 1); kabar('Ditambahkan ke keranjang.', '/keranjang'); });
    });

    // Halaman produk: Keranjang / Beli sekarang
    var pilihVarian = function () { var r = document.querySelector('[data-varian] input[name=varian]:checked'); return r ? r.value : null; };
    var jumlahDipilih = function () { var e = document.querySelector('[data-jumlah-n]'); return e ? Number(e.textContent) || 1 : 1; };
    document.querySelectorAll('[data-ke-keranjang]').forEach(function (b) {
        b.addEventListener('click', function () { var v = pilihVarian(); if (!v) return; K.tambah(v, jumlahDipilih()); kabar('Ditambahkan ke keranjang.', '/keranjang'); });
    });
    document.querySelectorAll('[data-beli]').forEach(function (b) {
        b.addEventListener('click', function (e) { var v = pilihVarian(); if (!v) return; e.preventDefault(); K.tambah(v, jumlahDipilih()); location.href = '/checkout'; });
    });

    // Ambil data terkini varian dari server
    var ambilData = function (cb) {
        var d = K.isi(); if (!d.length) { cb(d, {}, 0); return; }
        fetch('/keranjang/data?v=' + d.map(function (i) { return i.v; }).join(','), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) { cb(d, j.varian || {}, j.minimal || 0); })
            .catch(function () { cb(d, null, 0); });
    };

    // Halaman keranjang
    var hk = document.querySelector('[data-halaman-keranjang]');
    if (hk) {
        var gambarKeranjang = function () {
            ambilData(function (d, info, minimal) {
                var daftar = hk.querySelector('[data-daftar]'), kosong = hk.querySelector('[data-kosong]'), ringkas = hk.querySelector('[data-ringkas]');
                if (info === null) { daftar.innerHTML = '<p class="at-k-galat">Keranjang belum bisa dimuat. Periksa koneksi lalu muat ulang halaman.</p>'; return; }
                var subtotal = 0, adaHabis = false, html = '';
                d.forEach(function (i) {
                    var x = info[i.v];
                    if (!x) { K.hapus(i.v); return; }
                    if (!x.tersedia) adaHabis = true; else subtotal += x.harga * i.q;
                    html += '<li class="at-k-baris' + (x.tersedia ? '' : ' habis') + '">' +
                        (x.gambar ? '<a href="' + esc(x.url) + '" class="at-k-img"><img src="' + esc(x.gambar) + '" alt="" width="72" height="72" loading="lazy"></a>' : '<span class="at-k-img"></span>') +
                        '<div class="at-k-tx"><a href="' + esc(x.url) + '" class="at-k-nm">' + esc(x.produk) + '</a><span class="at-k-vr">' + esc(x.varian) + '</span>' +
                        (x.tersedia ? '<span class="at-k-hg">' + rp(x.harga) + (x.coret ? ' <s>' + rp(x.coret) + '</s>' : '') + '</span>' : '<span class="at-k-hb">Tidak tersedia</span>') +
                        '<div class="at-k-aksi"><div class="at-k-qty" role="group" aria-label="Jumlah ' + esc(x.produk) + '">' +
                        '<button type="button" data-q="-1" data-v="' + i.v + '" aria-label="Kurangi">−</button><span>' + i.q + '</span><button type="button" data-q="1" data-v="' + i.v + '" aria-label="Tambah">+</button></div>' +
                        '<button type="button" class="at-k-hapus" data-hapus="' + i.v + '">Hapus</button></div></div></li>';
                });
                daftar.innerHTML = html;
                var ada = html !== '';
                kosong.hidden = ada; ringkas.hidden = !ada;
                hk.querySelector('[data-subtotal]').textContent = rp(subtotal);
                var kurang = minimal > 0 && subtotal < minimal;
                var info2 = hk.querySelector('[data-info-min]');
                info2.hidden = !kurang; if (kurang) info2.textContent = 'Minimal belanja ' + rp(minimal) + '. Tambah ' + rp(minimal - subtotal) + ' lagi.';
                var hb = hk.querySelector('[data-info-habis]'); hb.hidden = !adaHabis;
                var lanjut = hk.querySelector('[data-lanjut]');
                var boleh = ada && !kurang && !adaHabis;
                lanjut.setAttribute('aria-disabled', boleh ? 'false' : 'true'); lanjut.classList.toggle('mati', !boleh);
            });
        };
        hk.addEventListener('click', function (e) {
            var q = e.target.closest('[data-q]'), h = e.target.closest('[data-hapus]'), l = e.target.closest('[data-lanjut]');
            if (q) { var x = K.isi().find(function (i) { return i.v == q.dataset.v; }); if (x) { K.ubah(x.v, x.q + Number(q.dataset.q)); gambarKeranjang(); } }
            if (h) { K.hapus(h.dataset.hapus); gambarKeranjang(); }
            if (l && l.getAttribute('aria-disabled') === 'true') e.preventDefault();
        });
        gambarKeranjang();
    }

    // Halaman checkout
    var hc = document.querySelector('[data-halaman-checkout]');
    if (hc) {
        ambilData(function (d, info, minimal) {
            if (!d.length) { location.replace('/keranjang'); return; }
            var html = '', subtotal = 0, valid = [];
            d.forEach(function (i) {
                var x = info && info[i.v]; if (!x || !x.tersedia) return;
                subtotal += x.harga * i.q; valid.push({ v: i.v, q: i.q });
                html += '<li><span>' + esc(x.produk) + ' – ' + esc(x.varian) + ' <b>× ' + i.q + '</b></span><span>' + rp(x.harga * i.q) + '</span></li>';
            });
            if (!valid.length) { location.replace('/keranjang'); return; }
            hc.querySelector('[data-ringkasan]').innerHTML = html;
            hc.querySelectorAll('[data-subtotal]').forEach(function (e) { e.textContent = rp(subtotal); });
            hc.querySelector('input[name=isi]').value = JSON.stringify(valid);
            var kirim = hc.querySelector('[data-kirim-pesanan]');
            if (minimal > 0 && subtotal < minimal) { kirim.disabled = true; hc.querySelector('[data-info-min]').hidden = false; }
        });
        hc.querySelector('form').addEventListener('submit', function () { var b = hc.querySelector('[data-kirim-pesanan]'); b.disabled = true; b.textContent = 'Mengirim pesanan…'; });
    }

    // Tombol kembali ke atas, muncul setelah menggulir 520 px; lingkarannya menunjukkan sejauh mana halaman dibaca
    (function () {
        var R = 13, C = 2 * Math.PI * R, b = document.createElement('button');
        b.id = 'at-top'; b.type = 'button'; b.setAttribute('aria-label', 'Kembali ke atas'); b.title = 'Kembali ke atas';
        b.innerHTML = '<svg class="ring" viewBox="0 0 32 32" aria-hidden="true"><circle class="trk" cx="16" cy="16" r="' + R + '"/><circle class="bar" cx="16" cy="16" r="' + R + '" stroke-dasharray="' + C + '" stroke-dashoffset="' + C + '"/></svg>' +
            '<svg class="arw" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 18V6"/><path d="M7 11l5-5 5 5"/></svg>';
        document.body.appendChild(b);
        if (document.querySelector('.at-k-bawah, [data-ke-keranjang]')) document.body.classList.add('at-ada-bawah');
        var bar = b.querySelector('.bar'), jalan = false;
        var perbarui = function () {
            jalan = false;
            var y = window.scrollY || document.documentElement.scrollTop, maks = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            b.classList.toggle('on', y > 520);
            bar.style.strokeDashoffset = String(C * (1 - Math.min(1, y / maks)));
        };
        window.addEventListener('scroll', function () { if (!jalan) { jalan = true; requestAnimationFrame(perbarui); } }, { passive: true });
        window.addEventListener('resize', perbarui);
        b.addEventListener('click', function () {
            var pelan = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: pelan ? 'auto' : 'smooth' });
            var tujuan = document.querySelector('main, #atpg .pg, h1'); if (tujuan) { tujuan.setAttribute('tabindex', '-1'); tujuan.focus({ preventScroll: true }); }
        });
        perbarui();
    })();

    // Halaman pesanan baru: keranjang dikosongkan
    if (document.querySelector('[data-kosongkan-keranjang]')) K.kosongkan();
})();
