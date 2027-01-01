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

    // Lembar "Bagikan" seperti prototipe: WhatsApp, Facebook, X, Telegram, LinkedIn, Pinterest, Email, IG/TikTok, salin tautan
    (function () {
        var lembar = document.getElementById('at-bagikan'); if (!lembar) return;
        var data = {}, asal = null;
        var enc = encodeURIComponent;
        var tujuan = {
            wa: function (d) { return 'https://wa.me/?text=' + enc(d.judul + '\n' + d.url); },
            fb: function (d) { return 'https://www.facebook.com/sharer/sharer.php?u=' + enc(d.url); },
            x: function (d) { return 'https://x.com/intent/post?text=' + enc(d.judul) + '&url=' + enc(d.url); },
            tg: function (d) { return 'https://t.me/share/url?url=' + enc(d.url) + '&text=' + enc(d.judul); },
            li: function (d) { return 'https://www.linkedin.com/sharing/share-offsite/?url=' + enc(d.url); },
            pin: function (d) { return 'https://www.pinterest.com/pin/create/button/?url=' + enc(d.url) + '&description=' + enc(d.judul) + (d.gambar ? '&media=' + enc(d.gambar) : ''); },
            mail: function (d) { return 'mailto:?subject=' + enc(d.judul) + '&body=' + enc(d.judul + '\n\n' + d.url); }
        };
        var salin = function (teks, pesan) {
            var selesai = function () { kabar(pesan || 'Tautan disalin.'); };
            if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(teks).then(selesai, selesai);
            else { var t = document.createElement('textarea'); t.value = teks; t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} t.remove(); selesai(); }
        };
        var tutup = function () { lembar.hidden = true; document.documentElement.style.overflow = ''; if (asal) asal.focus(); };
        var buka = function (b) {
            asal = b;
            var gambar = b.dataset.gambar || (document.querySelector('meta[property="og:image"]') || {}).content || '';
            data = { url: b.dataset.bagikan || location.href, judul: b.dataset.judul || document.title, jenis: b.dataset.jenis || 'AkarTanah', gambar: gambar };
            lembar.querySelector('[data-bg-judul]').textContent = data.judul;
            lembar.querySelector('[data-bg-jenis]').textContent = data.jenis;
            var img = lembar.querySelector('[data-bg-gambar]'); if (gambar) img.src = gambar;
            lembar.querySelectorAll('[data-bg-ke]').forEach(function (a) { var f = tujuan[a.dataset.bgKe]; a.href = f ? f(data) : '#'; });
            lembar.querySelector('[data-bg-lain]').hidden = !navigator.share;
            lembar.hidden = false; document.documentElement.style.overflow = 'hidden';
            lembar.querySelector('[data-tutup-bagikan].tap-target').focus();
        };
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-bagikan]'); if (b) { e.preventDefault(); buka(b); }
        });
        lembar.addEventListener('click', function (e) {
            if (e.target.closest('[data-tutup-bagikan]')) { tutup(); return; }
            var ke = e.target.closest('[data-bg-ke]');
            if (ke && ke.dataset.bgKe === 'ig') { e.preventDefault(); salin(data.url, 'Tautan disalin. Tempel di Instagram atau TikTok.'); return; }
            if (ke) { setTimeout(tutup, 300); return; }
            if (e.target.closest('[data-bg-salin]')) { salin(data.url); tutup(); return; }
            if (e.target.closest('[data-bg-lain]')) { navigator.share({ title: data.judul, url: data.url }).catch(function () {}); tutup(); }
        });
        document.addEventListener('keydown', function (e) { if (!lembar.hidden && e.key === 'Escape') tutup(); });
    })();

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
            // Tampilkan foto varian: geser galeri ke fotonya; bila tidak ada di galeri, ganti foto pertama
            if (d.gambar && !(window.atGaleriKe && window.atGaleriKe(d.gambar))) set('[data-gambar-utama]', function (e) { e.src = d.gambar; });
            // Status stok varian (hanya tampil bila stok terhubung ke penjualan)
            var habis = d.stok === 'Habis';
            set('[data-stok-label]', function (e) { e.hidden = !d.stok; e.textContent = d.stok || ''; e.dataset.s = d.stok || ''; });
            set('[data-stok-teks]', function (e) { e.textContent = d.stok || e.dataset.asal; });
            set('[data-ke-keranjang]', function (e) { e.disabled = habis; });
            set('[data-beli]', function (e) {
                e.setAttribute('aria-disabled', habis ? 'true' : 'false');
                var t = e.querySelector('span'); if (t) t.textContent = habis ? 'Stok habis' : (d.stok === 'Pre-order' ? 'Pre-order' : 'Beli sekarang');
            });
        };
        pv.querySelectorAll('input[name=varian]').forEach(function (r) { r.addEventListener('change', perbarui); });
        pv.querySelectorAll('[data-jumlah]').forEach(function (b) {
            b.addEventListener('click', function () { jumlah = Math.max(1, Math.min(999, jumlah + Number(b.dataset.jumlah))); perbarui(); });
        });
    }

    // Galeri foto produk: penghitung, thumbnail, dan lompat ke foto varian
    var gal = document.querySelector('[data-galeri]'), gn = document.querySelector('[data-galeri-n]'), gt = document.querySelector('[data-galeri-thumb]');
    if (gal) {
        var thumbs = gt ? gt.querySelectorAll('[data-ke]') : [];
        var ke = function (i, halus) { gal.scrollTo({ left: i * gal.clientWidth, behavior: halus === false ? 'auto' : 'smooth' }); };
        var tandai = function (i) {
            if (gn) gn.textContent = i + 1;
            thumbs.forEach(function (t, j) { if (j === i) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current'); });
            var t = thumbs[i];
            // geser baris thumbnail (tanpa menggulir halaman) agar thumbnail aktif terlihat
            if (t && gt) { var kiri = t.offsetLeft - gt.offsetLeft, kanan = kiri + t.offsetWidth; if (kiri < gt.scrollLeft + 16 || kanan > gt.scrollLeft + gt.clientWidth - 16) gt.scrollTo({ left: kiri - 16, behavior: 'smooth' }); }
        };
        var akhir = -1;
        gal.addEventListener('scroll', function () { var i = Math.round(gal.scrollLeft / gal.clientWidth); if (i !== akhir) { akhir = i; tandai(i); } }, { passive: true });
        thumbs.forEach(function (t) {
            t.addEventListener('click', function () {
                // Thumbnail milik varian juga memilih varian itu (kecuali habis); lainnya hanya menampilkan foto
                var r = t.dataset.pilihVarian && document.querySelector('[data-varian] input[name=varian][value="' + t.dataset.pilihVarian + '"]');
                if (r && !r.disabled) { if (!r.checked) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); } }
                ke(Number(t.dataset.ke));
            });
        });
        window.atGaleriKe = function (url) {
            var slides = gal.querySelectorAll('[data-slide]');
            for (var i = 0; i < slides.length; i++) { if (slides[i].dataset.slide === url) { ke(i); return true; } }
            return false;
        };
    }

    // Tab lompat (mis. Profil: Tentang kami / Bantuan & kontak)
    document.querySelectorAll('.pf-tabs').forEach(function (g) {
        var t = g.querySelectorAll('a'), root = g.closest('.pf-root'), stk = g.closest('[data-pf-stk]');
        var kunciTab = function (a) { return (a.getAttribute('href') || '').indexOf('bantuan') > -1 ? 'b' : 't'; };
        // Ganti isi tanpa melompat: bila tab sedang menempel, gulir ke posisi asli tab (isi baru mulai tepat di bawahnya);
        // bila belum menempel, halaman tidak digulir sama sekali.
        var pilih = function (a, tanpaGulir) {
            t.forEach(function (x) { x.setAttribute('aria-selected', x === a ? 'true' : 'false'); });
            if (!root) return;
            var awalTab = stk ? stk.getBoundingClientRect().top : 0, atas = stk ? parseFloat(getComputedStyle(stk).top) || 0 : 0;
            var menempel = stk && Math.abs(awalTab - atas) < 2 && window.scrollY > 0;
            root.dataset.pfv = kunciTab(a);
            if (history.replaceState) history.replaceState(null, '', a.getAttribute('href'));
            if (!tanpaGulir && menempel) {
                stk.style.position = 'static';
                var asli = stk.getBoundingClientRect().top + window.scrollY - atas;
                stk.style.position = '';
                window.scrollTo(0, asli);
            }
        };
        t.forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); pilih(a); }); });
        var awal = Array.prototype.find.call(t, function (a) { return location.hash && a.getAttribute('href') === location.hash; });
        if (awal) {
            // Alamat #pf-tentang / #pf-bantuan hanya memilih tab; batalkan lompatan bawaan browser ke bagian itu
            pilih(awal, true);
            var keAtas = function () { window.scrollTo(0, 0); };
            keAtas(); requestAnimationFrame(keAtas); window.addEventListener('load', keAtas, { once: true });
        }
        window.addEventListener('hashchange', function () {
            var h = Array.prototype.find.call(t, function (a) { return a.getAttribute('href') === location.hash; });
            if (h) { pilih(h, true); window.scrollTo(0, 0); }
        });
        // Tautan lain di halaman yang menuju bagian Bantuan (mis. #pf-bayar) ikut membuka tabnya
        document.querySelectorAll('.pf-root a[href^="#pf-"]').forEach(function (l) {
            if (g.contains(l)) return;
            l.addEventListener('click', function () { var b = Array.prototype.find.call(t, function (a) { return kunciTab(a) === 'b'; }); if (b) pilih(b, true); });
        });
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
    // Isi: [{v: idVarian, q}] untuk produk, [{p: idPromo, q}] untuk paket promo
    var kunciBaris = function (i) { return i.p ? 'p' + i.p : 'v' + i.v; };
    var K = {
        isi: function () { try { var d = JSON.parse(localStorage.getItem(KUNCI) || '[]'); return Array.isArray(d) ? d.filter(function (x) { return x && (x.v > 0 || x.p > 0) && x.q > 0; }) : []; } catch (e) { return []; } },
        simpan: function (d) { try { localStorage.setItem(KUNCI, JSON.stringify(d)); } catch (e) {} K.lencana(); },
        tambah: function (v, q, jenis, maks) {
            var baru = jenis === 'p' ? { p: Number(v), q: q } : { v: Number(v), q: q }, k = kunciBaris(baru), d = K.isi(), x = d.find(function (i) { return kunciBaris(i) === k; });
            var batas = maks || 999;
            if (x) x.q = Math.min(batas, x.q + q); else { baru.q = Math.min(batas, q); d.push(baru); }
            K.simpan(d);
        },
        ubah: function (k, q, maks) { K.simpan(K.isi().map(function (i) { if (kunciBaris(i) === k) i.q = Math.max(1, Math.min(maks || 999, q)); return i; })); },
        hapus: function (k) { K.simpan(K.isi().filter(function (i) { return kunciBaris(i) !== k; })); },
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

    // Tombol Pesan di kartu promo
    document.querySelectorAll('[data-tambah-promo]').forEach(function (b) {
        b.addEventListener('click', function (e) { e.preventDefault(); K.tambah(b.dataset.tambahPromo, 1, 'p', Number(b.dataset.maks) || 5); kabar('Paket promo ditambahkan ke keranjang.', '/keranjang'); });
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
        var v = d.filter(function (i) { return i.v; }).map(function (i) { return i.v; }), p = d.filter(function (i) { return i.p; }).map(function (i) { return i.p; });
        fetch('/keranjang/data?v=' + v.join(',') + '&p=' + p.join(','), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                var info = {};
                Object.keys(j.varian || {}).forEach(function (k) { var x = j.varian[k]; info['v' + k] = { nama: x.produk, sub: x.varian, harga: x.harga, coret: x.coret, gambar: x.gambar, url: x.url, tersedia: x.tersedia, stok: x.stok, maks: 999 }; });
                Object.keys(j.promo || {}).forEach(function (k) { var x = j.promo[k]; info['p' + k] = { nama: x.judul, sub: x.isi, harga: x.harga, coret: x.normal, gambar: x.gambar, url: null, tersedia: x.tersedia, maks: x.maks || 1, label: x.label, promo: true }; });
                cb(d, info, j.minimal || 0);
            })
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
                    var k = kunciBaris(i), x = info[k];
                    if (!x) { K.hapus(k); return; }
                    if (x.tersedia && i.q > x.maks) { K.ubah(k, x.maks, x.maks); i.q = x.maks; }
                    if (!x.tersedia) adaHabis = true; else subtotal += x.harga * i.q;
                    var buka = x.url ? '<a href="' + esc(x.url) + '"' : '<span', tutup = x.url ? '</a>' : '</span>';
                    html += '<li class="at-k-baris' + (x.tersedia ? '' : ' habis') + (x.promo ? ' promo' : '') + '">' +
                        (x.gambar ? buka + ' class="at-k-img"><img src="' + esc(x.gambar) + '" alt="" width="72" height="72" loading="lazy">' + tutup : '<span class="at-k-img"></span>') +
                        '<div class="at-k-tx">' + (x.promo && x.label ? '<span class="at-k-lbl">' + esc(x.label) + '</span>' : '') + buka + ' class="at-k-nm">' + esc(x.nama) + tutup + '<span class="at-k-vr">' + esc(x.sub) + '</span>' +
                        (x.tersedia ? '<span class="at-k-hg">' + rp(x.harga) + (x.coret && x.coret > x.harga ? ' <s>' + rp(x.coret) + '</s>' : '') + '</span>' : '<span class="at-k-hb">' + (x.promo ? 'Promo sudah berakhir atau stok habis' : (x.stok === 'Habis' ? 'Stok habis' : 'Tidak tersedia')) + '</span>') +
                        (x.tersedia && (x.stok === 'Pre-order' || x.stok === 'Sisa sedikit') ? '<span class="at-k-stok">' + esc(x.stok) + '</span>' : '') +
                        '<div class="at-k-aksi"><div class="at-k-qty" role="group" aria-label="Jumlah ' + esc(x.nama) + '">' +
                        '<button type="button" data-q="-1" data-k="' + k + '" aria-label="Kurangi">−</button><span>' + i.q + '</span><button type="button" data-q="1" data-k="' + k + '" data-maks="' + x.maks + '" aria-label="Tambah"' + (i.q >= x.maks ? ' disabled' : '') + '>+</button></div>' +
                        '<button type="button" class="at-k-hapus" data-hapus="' + k + '">Hapus</button></div>' +
                        (x.promo && x.tersedia && i.q >= x.maks ? '<span class="at-k-vr">Maksimal ' + x.maks + ' paket per pesanan.</span>' : '') + '</div></li>';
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
            if (q) { var x = K.isi().find(function (i) { return kunciBaris(i) === q.dataset.k; }); if (x) { K.ubah(q.dataset.k, x.q + Number(q.dataset.q), Number(q.dataset.maks) || 999); gambarKeranjang(); } }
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
                var k = kunciBaris(i), x = info && info[k]; if (!x || !x.tersedia) return;
                var q = Math.min(i.q, x.maks);
                subtotal += x.harga * q; valid.push(i.p ? { p: i.p, q: q } : { v: i.v, q: q });
                html += '<li><span>' + (x.promo ? '<em class="at-k-lbl">Promo</em> ' + esc(x.nama) : esc(x.nama) + ' – ' + esc(x.sub)) + ' <b>× ' + q + '</b></span><span>' + rp(x.harga * q) + '</span></li>';
            });
            if (!valid.length) { location.replace('/keranjang'); return; }
            hc.querySelector('[data-ringkasan]').innerHTML = html;
            hc.querySelectorAll('[data-subtotal]').forEach(function (e) { e.textContent = rp(subtotal); });
            hc.querySelector('input[name=isi]').value = JSON.stringify(valid);
            var kirim = hc.querySelector('[data-kirim-pesanan]');
            if (minimal > 0 && subtotal < minimal) { kirim.disabled = true; hc.querySelector('[data-info-min]').hidden = false; }
            if (ongkirSiap) ongkirSiap(subtotal);
        });
        var ongkirSiap = null;
        var fo = hc.querySelector('form[data-ongkir]');
        if (fo) ongkirSiap = pasangOngkir(fo);
        hc.querySelector('form').addEventListener('submit', function (e) {
            var b = hc.querySelector('[data-kirim-pesanan]');
            if (fo && !fo._manual) {
                var pesan = !fo.tujuan_id.value ? 'Pilih kecamatan atau kelurahan tujuan dari daftar.' : (!fo.kurir.value ? 'Pilih kurir pengiriman dulu.' : '');
                if (pesan) { e.preventDefault(); kabar(pesan); (fo.tujuan_id.value ? fo.querySelector('[data-pilih-kurir]') : fo.querySelector('[data-cari-tujuan]')).scrollIntoView({ block: 'center', behavior: 'smooth' }); return; }
            }
            b.disabled = true; b.textContent = 'Mengirim pesanan…';
        });
    }

    // Ongkir otomatis (RajaOngkir): cari tujuan, lalu pilih kurir. Harga diverifikasi ulang di server saat pesanan dikirim.
    function pasangOngkir(f) {
        var cari = f.querySelector('[data-cari-tujuan]'), daftar = f.querySelector('[data-daftar-tujuan]'), info = f.querySelector('[data-tujuan-info]');
        var kotak = f.querySelector('[data-pilih-kurir]'), isiKurir = f.querySelector('[data-daftar-kurir]');
        var elBiaya = f.querySelector('[data-ongkir-biaya]'), elKurir = f.querySelector('[data-ongkir-kurir]'), elTotal = f.querySelector('[data-total]');
        var subtotal = 0, hasil = [], aktifIdx = -1, tunda = null, minta = 0, tarif = [];
        var token = (f.querySelector('input[name=_token]') || {}).value || '';
        var totalkan = function () {
            var t = tarif.find(function (x) { return x.kode + '|' + x.layanan === f.kurir.value; });
            elBiaya.textContent = t ? rp(t.biaya) : (f.tujuan_id.value ? 'Pilih kurir' : 'Pilih tujuan');
            elKurir.textContent = t ? '(' + t.nama.replace(/\s*\(.*\)$/, '') + ' ' + t.layanan + ')' : '';
            elTotal.textContent = t ? rp(subtotal + t.biaya) : '–';
        };
        var manual = function (alasan) {
            // RajaOngkir tidak bisa dihubungi: kembali ke cara lama, ongkir dikonfirmasi admin
            f._manual = true; f.tujuan_id.value = ''; f.kurir.value = '';
            var k = f.querySelector('[data-kota-manual]'); k.hidden = false; k.querySelector('input').required = true;
            f.querySelector('[data-kodepos]').classList.remove('col-span-2');
            f.querySelector('[data-tujuan]').hidden = true; kotak.hidden = true;
            f.querySelector('[data-catatan-manual]').hidden = false;
            elBiaya.textContent = 'Dikonfirmasi admin'; elKurir.textContent = ''; elTotal.textContent = rp(subtotal) + ' + ongkir';
            if (alasan) kabar(alasan);
        };
        var tutup = function () { daftar.hidden = true; cari.setAttribute('aria-expanded', 'false'); aktifIdx = -1; };
        var tandai = function (i) {
            var li = daftar.children; aktifIdx = i;
            for (var n = 0; n < li.length; n++) li[n].setAttribute('aria-selected', n === i ? 'true' : 'false');
            if (li[i]) { cari.setAttribute('aria-activedescendant', li[i].id); li[i].scrollIntoView({ block: 'nearest' }); }
        };
        var tampil = function () {
            daftar.innerHTML = '';
            if (!hasil.length) { daftar.innerHTML = '<li class="kosong" role="option" aria-disabled="true">Tidak ditemukan. Coba nama kecamatan, kelurahan, atau kode pos.</li>'; }
            hasil.forEach(function (h, i) {
                var li = document.createElement('li'); li.id = 'tujuan-' + i; li.setAttribute('role', 'option'); li.textContent = h.label;
                li.addEventListener('mousedown', function (e) { e.preventDefault(); pilih(i); });
                daftar.appendChild(li);
            });
            daftar.hidden = false; cari.setAttribute('aria-expanded', 'true');
        };
        var pilih = function (i) {
            var h = hasil[i]; if (!h) return;
            cari.value = h.label; f.tujuan_id.value = h.id; f.tujuan_label.value = h.label;
            if (h.kodepos && !f.kodepos.value) f.kodepos.value = h.kodepos;
            tutup(); muatTarif();
        };
        var muatTarif = function () {
            if (!f.tujuan_id.value || !f.isi.value) return;
            var no = ++minta; f.kurir.value = ''; tarif = []; totalkan();
            kotak.hidden = false; isiKurir.innerHTML = '<p class="at-kurir-muat">Menghitung ongkir…</p>';
            var body = new URLSearchParams({ tujuan: f.tujuan_id.value, isi: f.isi.value, _token: token });
            fetch(f.dataset.urlTarif, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: body })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    if (no !== minta) return;
                    if (!j.ok) { manual('Ongkir otomatis sedang tidak tersedia. Pesanan tetap bisa dikirim, ongkir dikonfirmasi admin.'); return; }
                    tarif = j.data || [];
                    if (!tarif.length) { isiKurir.innerHTML = '<p class="at-kurir-muat">Belum ada kurir yang melayani tujuan ini. Pilih kecamatan lain, atau kirim pesanan dan admin akan mengonfirmasi ongkir.</p>'; manual(); return; }
                    isiKurir.innerHTML = '';
                    var lama = f.dataset.kurirLama || '';
                    tarif.forEach(function (t, i) {
                        var nilai = t.kode + '|' + t.layanan;
                        var l = document.createElement('label'); l.className = 'at-kurir-opsi';
                        var r = document.createElement('input'); r.type = 'radio'; r.name = 'pilihan_kurir'; r.value = nilai;
                        var a = document.createElement('span'); a.className = 'nm';
                        var b = document.createElement('b'); b.textContent = t.nama.replace(/\s*\(.*\)$/, '') + ' ' + t.layanan;
                        var c = document.createElement('small'); c.textContent = [t.deskripsi, t.etd ? 'estimasi ' + t.etd + ' hari' : ''].filter(Boolean).join(' · ');
                        a.appendChild(b); a.appendChild(c);
                        var h = document.createElement('span'); h.className = 'hg'; h.textContent = rp(t.biaya);
                        r.addEventListener('change', function () { f.kurir.value = nilai; totalkan(); });
                        l.appendChild(r); l.appendChild(a); l.appendChild(h); isiKurir.appendChild(l);
                        if (nilai === lama || (!lama && i === 0)) { r.checked = true; f.kurir.value = nilai; }
                    });
                    f.dataset.kurirLama = '';
                    info.textContent = 'Berat kiriman ± ' + (j.berat >= 1000 ? (Math.round(j.berat / 100) / 10).toLocaleString('id-ID') + ' kg' : j.berat + ' g') + '.';
                    totalkan();
                })
                .catch(function () { if (no === minta) manual('Ongkir otomatis sedang tidak tersedia. Pesanan tetap bisa dikirim, ongkir dikonfirmasi admin.'); });
        };
        cari.addEventListener('input', function () {
            f.tujuan_id.value = ''; f.tujuan_label.value = ''; f.kurir.value = ''; kotak.hidden = true; tarif = []; totalkan();
            clearTimeout(tunda);
            var q = cari.value.trim(); if (q.length < 3) { tutup(); return; }
            tunda = setTimeout(function () {
                fetch(f.dataset.urlTujuan + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (cari.value.trim() !== q) return;
                        if (!j.ok) { manual('Pencarian tujuan sedang tidak tersedia. Isi kota secara manual, ongkir dikonfirmasi admin.'); return; }
                        hasil = j.data || []; tampil();
                    })
                    .catch(function () { manual('Pencarian tujuan sedang tidak tersedia. Isi kota secara manual, ongkir dikonfirmasi admin.'); });
            }, 350);
        });
        cari.addEventListener('keydown', function (e) {
            if (daftar.hidden || !hasil.length) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); tandai(Math.min(hasil.length - 1, aktifIdx + 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); tandai(Math.max(0, aktifIdx - 1)); }
            else if (e.key === 'Enter') { e.preventDefault(); pilih(aktifIdx < 0 ? 0 : aktifIdx); }
            else if (e.key === 'Escape') tutup();
        });
        cari.addEventListener('blur', function () { setTimeout(tutup, 150); });
        // Kembali dari galat validasi: tujuan dan kurir lama dipakai lagi
        f.dataset.kurirLama = f.kurir.value;
        return function (s) { subtotal = s; totalkan(); if (f.tujuan_id.value) muatTarif(); };
    }

    // Geser perbandingan sketsa dan hasil akhir (Layanan): sketsa menutup foto jadi sesuai posisi geser
    document.querySelectorAll('.ba .ba-r').forEach(function (r) {
        var ba = r.closest('.ba');
        var atur = function () { ba.style.setProperty('--p', r.value + '%'); };
        r.addEventListener('input', atur);
        r.addEventListener('change', atur);
        atur();
    });

    // Hasil kerja (Layanan): ketuk foto untuk membuka kartu cerita proyek, seperti prototipe
    (function () {
        var sumber = document.getElementById('data-proyek');
        var galeri = document.querySelector('[data-proyek-galeri]');
        if (!sumber || !galeri) return;
        var daftar = [];
        try { daftar = JSON.parse(sumber.textContent) || []; } catch (e) { return; }
        if (!daftar.length) return;
        var L = null, i = 0, asal = null, sx = null;
        var el = function (tag, kelas, teks) {
            var n = document.createElement(tag);
            if (kelas) n.className = kelas;
            if (teks != null) n.textContent = teks;
            return n;
        };
        var geser = function (d) { i = (i + d + daftar.length) % daftar.length; gambar(); };
        function gambar() {
            var r = daftar[i], c = L.querySelector('.pjm-c');
            c.textContent = '';
            var im = el('div', 'pjm-im'), img = el('img');
            img.src = r.img; img.alt = r.t;
            im.appendChild(img); im.appendChild(el('span', 'tg', r.tag));
            var bd = el('div', 'pjm-bd');
            var h = el('h3', null, r.t); h.id = 'pjm-t'; bd.appendChild(h);
            if (r.m) bd.appendChild(el('p', 'mt', r.m));
            if (r.q) {
                bd.appendChild(el('blockquote', null, '\u201C' + r.q + '\u201D'));
                if (r.c) bd.appendChild(el('p', 'ct', r.c));
            }
            var nv = el('div', 'pjm-nv');
            var pv = el('button', 'pv', '\u2039'), nx = el('button', 'nx', '\u203A');
            pv.type = nx.type = 'button';
            pv.setAttribute('aria-label', 'Proyek sebelumnya');
            nx.setAttribute('aria-label', 'Proyek berikutnya');
            pv.onclick = function () { geser(-1); };
            nx.onclick = function () { geser(1); };
            var hit = el('span', null, (i + 1) + ' / ' + daftar.length);
            hit.setAttribute('aria-live', 'polite');
            nv.appendChild(pv); nv.appendChild(hit); nv.appendChild(nx);
            bd.appendChild(nv);
            var cta = el('button', 'pjm-cta', 'Minta penawaran serupa');
            cta.type = 'button';
            cta.onclick = function () {
                tutup();
                var f = document.getElementById('form-layanan');
                if (f) f.scrollIntoView({ behavior: 'smooth', block: 'start' });
            };
            bd.appendChild(cta);
            c.appendChild(im); c.appendChild(bd);
        }
        function tutup() {
            if (!L) return;
            var x = L;
            L = null;
            x.classList.remove('on');
            document.documentElement.style.overflow = '';
            setTimeout(function () { x.remove(); }, 200);
            if (asal && asal.focus) asal.focus();
        }
        function buka(k) {
            i = k;
            asal = document.activeElement;
            L = el('div', 'pjm');
            L.setAttribute('role', 'dialog');
            L.setAttribute('aria-modal', 'true');
            L.setAttribute('aria-labelledby', 'pjm-t');
            var bg = el('div', 'pjm-bg'), x = el('button', 'pjm-x', '\u00D7');
            x.type = 'button';
            x.setAttribute('aria-label', 'Tutup');
            L.appendChild(bg); L.appendChild(el('div', 'pjm-c')); L.appendChild(x);
            document.body.appendChild(L);
            gambar();
            bg.onclick = tutup;
            x.onclick = tutup;
            document.documentElement.style.overflow = 'hidden';
            L.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
            L.addEventListener('touchend', function (e) {
                if (sx == null) return;
                var d = e.changedTouches[0].clientX - sx;
                if (Math.abs(d) > 50) geser(d < 0 ? 1 : -1);
                sx = null;
            });
            requestAnimationFrame(function () { if (L) { L.classList.add('on'); x.focus(); } });
        }
        document.addEventListener('keydown', function (e) {
            if (!L) return;
            if (e.key === 'Escape') tutup();
            else if (e.key === 'ArrowRight') geser(1);
            else if (e.key === 'ArrowLeft') geser(-1);
            else if (e.key === 'Tab') {
                var f = L.querySelectorAll('button');
                var awal = f[0], akhir = f[f.length - 1];
                if (e.shiftKey && document.activeElement === awal) { e.preventDefault(); akhir.focus(); }
                else if (!e.shiftKey && document.activeElement === akhir) { e.preventDefault(); awal.focus(); }
            }
        });
        galeri.addEventListener('click', function (e) {
            var b = e.target.closest('[data-proyek]');
            if (b) buka(parseInt(b.getAttribute('data-proyek'), 10) || 0);
        });
    })();

    // Cek Batch: pindai QR dari kamera HP (BarcodeDetector, atau jsQR di iPhone), atau baca dari foto
    (function () {
        var r = document.querySelector('[data-cek-batch]');
        if (!r) return;
        var f = r.querySelector('.bq'), inp = r.querySelector('#bq-in'), sc = r.querySelector('.bscan');
        var vid = sc.querySelector('video'), sst = sc.querySelector('.sst');
        var stream = null, loop = 0, det = null, sibuk = false, n = 0;
        var cv = document.createElement('canvas'), cx = cv.getContext('2d', { willReadFrequently: true });
        var urlBatch = r.getAttribute('data-url');

        function bersih(k) { return String(k || '').replace(/\s+/g, '').toUpperCase(); }
        function buka(k) { k = bersih(k); if (k) location.href = urlBatch + '/' + encodeURIComponent(k); }
        // QR berisi alamat .../batch/KODE, ?batch=KODE, atau kode saja
        function ambilKode(t) {
            t = String(t || '').trim();
            var m = t.match(/\/batch\/([A-Za-z0-9-]+)/) || t.match(/[?&#]batch=([A-Za-z0-9-]+)/i) || t.match(/\b([A-Z]{2}-[A-Z]{2}-\d{4}-\d{2})\b/i);
            if (m) return m[1];
            return /^[A-Za-z0-9-]{3,40}$/.test(t) ? t : '';
        }
        function ketemu(t) {
            var k = ambilKode(t);
            if (!k) { sst.textContent = 'QR ini bukan Kartu Mutu AkarTanah. Coba QR di kemasan, atau ketik nomor batch.'; return false; }
            berhenti();
            if (navigator.vibrate) navigator.vibrate(60);
            sst.textContent = 'Batch ' + bersih(k) + ' ditemukan, membuka Kartu Mutu…';
            buka(k);
            return true;
        }
        function mode(m) {
            r.querySelectorAll('.bmode [data-m]').forEach(function (b) { b.setAttribute('aria-selected', String(b.getAttribute('data-m') === m)); });
            sc.hidden = m !== 'scan';
            f.hidden = m === 'scan';
            if (m === 'scan') mulai(); else { berhenti(); setTimeout(function () { inp.focus(); }, 50); }
        }
        function muatJsQR(cb) {
            if (window.jsQR) return cb();
            var s = document.createElement('script');
            s.src = r.getAttribute('data-jsqr');
            s.onload = cb;
            s.onerror = function () { sst.textContent = 'Pemindai tidak dapat dimuat. Ketik nomor batch secara manual.'; };
            document.head.appendChild(s);
        }
        function bacaKanvas() {
            if (!cv.width || !cv.height || !window.jsQR) return null;
            var d = cx.getImageData(0, 0, cv.width, cv.height), q = window.jsQR(d.data, cv.width, cv.height, { inversionAttempts: 'attemptBoth' });
            return q && q.data;
        }
        function detik() {
            if (!stream) return;
            loop = requestAnimationFrame(detik);
            if (vid.readyState < 2) return;
            if (det) {
                if (sibuk) return;
                sibuk = true;
                det.detect(vid).then(function (c) { sibuk = false; if (c && c.length) ketemu(c[0].rawValue); }, function () { sibuk = false; });
                return;
            }
            if ((n = n + 1) % 6) return;
            var w = Math.min(640, vid.videoWidth), h = Math.round(w * vid.videoHeight / vid.videoWidth);
            cv.width = w; cv.height = h;
            cx.drawImage(vid, 0, 0, w, h);
            var t = bacaKanvas();
            if (t) ketemu(t);
        }
        function mulai() {
            if (stream) return;
            if (!window.isSecureContext) {
                sst.textContent = 'Kamera hanya bisa dibuka di alamat https. Gunakan "Pakai foto QR" atau ketik nomor batch.';
                return;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                sst.textContent = 'Kamera tidak tersedia di peramban ini. Gunakan "Pakai foto QR" atau ketik nomor batch.';
                return;
            }
            sst.textContent = 'Meminta izin kamera…';
            navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false }).then(function (st) {
                if (sc.hidden) { st.getTracks().forEach(function (t) { t.stop(); }); return; }
                stream = st;
                vid.srcObject = st;
                vid.play();
                sst.textContent = 'Arahkan kamera ke kode QR di Kartu Mutu kemasan.';
                det = null;
                if ('BarcodeDetector' in window) { try { det = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { det = null; } }
                if (det) detik(); else muatJsQR(detik);
            }, function (err) {
                sst.textContent = (err && err.name === 'NotAllowedError')
                    ? 'Izin kamera ditolak. Izinkan kamera di pengaturan peramban, gunakan "Pakai foto QR", atau ketik nomor batch.'
                    : 'Kamera tidak dapat dibuka. Gunakan "Pakai foto QR" atau ketik nomor batch.';
            });
        }
        function berhenti() {
            cancelAnimationFrame(loop);
            if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
            vid.srcObject = null;
        }
        r.querySelectorAll('.bmode [data-m]').forEach(function (b) { b.addEventListener('click', function () { mode(b.getAttribute('data-m')); }); });
        sc.querySelector('.sx').addEventListener('click', function () { mode('ketik'); });
        sc.querySelector('.sph input').addEventListener('change', function (e) {
            var fl = e.target.files && e.target.files[0];
            if (!fl) return;
            sst.textContent = 'Membaca foto…';
            var im = new Image();
            im.onload = function () {
                var w = Math.min(1200, im.naturalWidth), h = Math.round(w * im.naturalHeight / im.naturalWidth);
                cv.width = w; cv.height = h;
                cx.drawImage(im, 0, 0, w, h);
                URL.revokeObjectURL(im.src);
                var selesai = function (t) { if (!t || !ketemu(t)) { if (!t) sst.textContent = 'QR tidak terbaca. Coba foto lebih dekat dan terang, atau ketik nomor batch.'; } };
                var pakaiJsQR = function () { muatJsQR(function () { selesai(bacaKanvas()); }); };
                if ('BarcodeDetector' in window) {
                    try {
                        new window.BarcodeDetector({ formats: ['qr_code'] }).detect(cv).then(function (c) {
                            if (c && c[0]) selesai(c[0].rawValue); else pakaiJsQR();
                        }, pakaiJsQR);
                        return;
                    } catch (x) { /* lanjut ke jsQR */ }
                }
                pakaiJsQR();
            };
            im.src = URL.createObjectURL(fl);
            e.target.value = '';
        });
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!bersih(inp.value)) { inp.focus(); return; }
            buka(inp.value);
        });
        var cetak = r.querySelector('[data-cetak]');
        if (cetak) cetak.addEventListener('click', function () { window.print(); });
        window.addEventListener('pagehide', berhenti);
        // Tautan "Pindai QR" dari halaman lain membuka pemindai langsung (/batch?pindai=1 atau #pindai)
        if (/[?&]pindai=1/.test(location.search) || location.hash === '#pindai') mode('scan');
        else if (r.querySelector('.bcard, .bnf')) document.getElementById('hasil').scrollIntoView({ block: 'start' });
    })();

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

    // Hitung mundur promo (tampil bila kurang dari 3 hari)
    document.querySelectorAll('[data-hitung-mundur]').forEach(function (e) {
        var akhir = new Date(e.dataset.hitungMundur).getTime(), awal = e.textContent;
        var jalan = function () {
            var d = akhir - Date.now();
            if (d <= 0) { e.textContent = 'Promo sudah berakhir'; return; }
            if (d > 3 * 864e5) { e.textContent = awal; return; }
            var h = Math.floor(d / 864e5), j = Math.floor(d % 864e5 / 36e5), m = Math.floor(d % 36e5 / 6e4);
            e.textContent = 'Berakhir ' + (h ? h + ' hari ' : '') + j + ' jam ' + m + ' mnt lagi';
            setTimeout(jalan, 30000);
        };
        jalan();
    });

    // Halaman pesanan baru: keranjang dikosongkan
    if (document.querySelector('[data-kosongkan-keranjang]')) K.kosongkan();
})();

// Popup promo (seperti prototipe). Data dari dashboard: Konten › Popup promo; pemicu di Pengaturan situs.
(function () {
    var sumber = document.getElementById('data-popup-promo');
    if (!sumber) return;
    var D; try { D = JSON.parse(sumber.textContent); } catch (e) { return; }
    if (!D || !D.daftar || !D.daftar.length) return;
    var hariIni = function () { var d = new Date(); return d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate(); };
    var ambil = function (s, k) { try { return window[s].getItem(k); } catch (e) { return null; } };
    var taruh = function (s, k, v) { try { window[s].setItem(k, v); } catch (e) {} };
    var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var hargaTag = function (s) {
        var m = String(s).match(/^\s*Rp\s*([\d.]+)\s*$/); if (!m) return esc(s);
        var d = m[1], i = d.lastIndexOf('.');
        return '<span class="at-pt" style="font-size:26px;font-weight:800"><span class="at-pt-cur">Rp</span><span class="at-pt-main">' + (i > 0 ? d.slice(0, i) : d) + '</span>' + (i > 0 ? '<span class="at-pt-sub">' + d.slice(i + 1) + '</span>' : '') + '</span>';
    };
    // Batas frekuensi per popup: sesi, hari, sekali, selalu; plus "Jangan tampilkan lagi hari ini"
    var boleh = function (P) {
        if (D.pratinjau) return true;
        if (ambil('localStorage', 'atpopup:lewati:' + P.id) === hariIni()) return false;
        if (P.frek === 'sesi') return !ambil('sessionStorage', 'atpopup:sesi:' + P.id);
        if (P.frek === 'hari') return ambil('localStorage', 'atpopup:hari:' + P.id) !== hariIni();
        if (P.frek === 'sekali') return !ambil('localStorage', 'atpopup:sekali:' + P.id);
        return true;
    };
    var P = null;
    for (var n = 0; n < D.daftar.length; n++) if (boleh(D.daftar[n])) { P = D.daftar[n]; break; }
    if (!P) return;
    var tandai = function () {
        if (D.pratinjau) return;
        taruh('sessionStorage', 'atpopup:sesi:' + P.id, '1');
        taruh('localStorage', 'atpopup:hari:' + P.id, hariIni());
        if (P.frek === 'sekali') taruh('localStorage', 'atpopup:sekali:' + P.id, '1');
    };

    var tampil = function () {
        if (document.getElementById('at-promo')) return;
        tandai();
        var pct = (String(P.besar || '').match(/\d+%/) || [''])[0];
        var root = document.createElement('div'); root.id = 'at-promo';
        root.setAttribute('role', 'dialog'); root.setAttribute('aria-modal', 'true'); root.setAttribute('aria-label', 'Penawaran spesial AkarTanah');
        root.innerHTML =
            '<div class="pbd"></div>' +
            '<div class="pwrap">' +
                '<div class="pcard">' +
                    '<div class="phero">' +
                        '<span class="pspark" style="left:22px;top:46px" aria-hidden="true">✦</span><span class="pspark" style="right:30px;top:20px;animation-delay:.6s" aria-hidden="true">✦</span><span class="pspark" style="right:56px;top:92px;font-size:10px;animation-delay:1.1s" aria-hidden="true">✦</span>' +
                        '<span class="pribbon">' + esc(P.pita || '🌱 Penawaran spesial') + '</span>' +
                        '<div class="pbig">' + esc(P.besar || 'PROMO') + '</div>' +
                        (P.sub ? '<div class="psub">' + esc(P.sub) + '</div>' : '') +
                        (P.gambar ? '<div class="pimg"><img alt="" src="' + esc(P.gambar) + '">' + (pct ? '<span class="pdisc">' + esc(pct) + '<small>OFF</small></span>' : '') + '</div>' : '') +
                    '</div>' +
                    '<div class="pbody"' + (P.gambar ? '' : ' style="padding-top:22px"') + '>' +
                        '<div class="ptitle">' + esc(P.judul) + '</div>' +
                        (P.ket ? '<div class="pdesc">' + esc(P.ket) + '</div>' : '') +
                        (P.harga || P.coret ? '<div class="pprice">' + (P.coret ? '<span class="pold">' + esc(P.coret) + '</span>' : '') + (P.harga ? '<span class="pnew">' + hargaTag(P.harga) + '</span>' : '') + '</div>' : '') +
                        (P.akhir ? '<div class="pcd" aria-live="off">Berakhir dalam <b data-u="d">00</b><i>:</i><b data-u="h">00</b><i>:</i><b data-u="m">00</b><i>:</i><b data-u="s">00</b></div>' : '') +
                        (P.voucher ? '<div class="pvou"><div class="pvl"><span>Kode voucher</span><strong>' + esc(P.voucher) + '</strong></div><button type="button" class="pcopy">Salin</button></div>' : '') +
                        '<button type="button" class="pcta">' + esc(P.tombol) + '</button>' +
                        '<a class="pmore" href="' + esc(P.katalog) + '">Lihat produk lainnya</a>' +
                        (P.catatan ? '<div class="pnote">' + esc(P.catatan) + '</div>' : '') +
                    '</div>' +
                '</div>' +
                '<button type="button" class="pclose" aria-label="Tutup penawaran"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>' +
                (D.pratinjau ? '<p class="pskip">Pratinjau: hanya terlihat oleh tim</p>' : '<label class="pskip"><input type="checkbox"> Jangan tampilkan lagi hari ini</label>') +
            '</div>';
        document.body.appendChild(root);
        var asal = document.activeElement;
        var akhir = P.akhir ? new Date(P.akhir).getTime() : 0, sel = root.querySelectorAll('.pcd b'), iv = null;
        var detak = function () {
            var s = Math.max(0, Math.floor((akhir - Date.now()) / 1000)), v = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60), s % 60];
            for (var i = 0; i < sel.length; i++) sel[i].textContent = String(v[i]).padStart(2, '0');
        };
        if (sel.length) { detak(); iv = setInterval(detak, 1000); }
        var tutup = function () {
            var cb = root.querySelector('.pskip input');
            if (cb && cb.checked) taruh('localStorage', 'atpopup:lewati:' + P.id, hariIni());
            root.classList.remove('on'); clearInterval(iv);
            document.removeEventListener('keydown', tombol);
            setTimeout(function () { root.remove(); }, 320);
            if (asal && asal.focus) try { asal.focus({ preventScroll: true }); } catch (e) {}
        };
        var tombol = function (e) {
            if (e.key === 'Escape') { tutup(); return; }
            if (e.key !== 'Tab') return;
            var f = [].slice.call(root.querySelectorAll('button, a[href], input')).filter(function (x) { return x.offsetParent !== null; });
            if (!f.length) return;
            if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
            else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
        };
        document.addEventListener('keydown', tombol);
        root.querySelector('.pbd').addEventListener('click', tutup);
        root.querySelector('.pclose').addEventListener('click', tutup);
        var cp = root.querySelector('.pcopy');
        if (cp) cp.addEventListener('click', function () {
            var ok = function () { cp.textContent = 'Tersalin ✓'; setTimeout(function () { cp.textContent = 'Salin'; }, 1600); };
            try { navigator.clipboard.writeText(P.voucher).then(ok, ok); } catch (e) { ok(); }
        });
        root.querySelector('.pcta').addEventListener('click', function () {
            if (P.aksi !== 'wa' && P.url) {
                tutup();
                if (/^https:\/\//.test(P.url) && P.url.indexOf(location.origin) !== 0) window.open(P.url, '_blank', 'noopener'); else location.href = P.url;
                return;
            }
            var wa = document.documentElement.dataset.wa || '';
            var pesan = 'Halo AkarTanah, saya ingin mengambil promo *' + P.judul + '*' + (P.harga ? ' (' + P.harga + ')' : '') + (P.voucher ? ' dengan kode voucher *' + P.voucher + '*' : '') + '.';
            window.open('https://wa.me/' + wa + '?text=' + encodeURIComponent(pesan), '_blank', 'noopener');
            tutup();
        });
        requestAnimationFrame(function () { requestAnimationFrame(function () { root.classList.add('on'); root.querySelector('.pcta').focus({ preventScroll: true }); }); });
    };

    // Pemicu: diam selama waktu tunggu (bawaan 15 detik) atau sejak halaman dibuka
    var ms = P.tunda != null ? P.tunda : D.tunda, mode = D.pemicu, selesai = false, tm = null, t0 = Date.now();
    var EV = ['pointerdown', 'touchstart', 'keydown', 'wheel', 'scroll', 'mousemove'];
    var jalankan = function () {
        if (selesai) return;
        // Jangan menimpa jendela lain yang sedang terbuka (share sheet, kartu proyek, pemindai, dll.)
        if (document.querySelector('[role="dialog"][aria-modal="true"]:not(#at-promo):not([hidden])')) { tm = setTimeout(jalankan, Math.max(3000, ms)); return; }
        selesai = true; EV.forEach(function (t) { window.removeEventListener(t, pacu, true); }); tampil();
    };
    var pacu = function () {
        if (selesai) return; clearTimeout(tm);
        tm = setTimeout(jalankan, mode === 'waktu' ? Math.max(0, ms - (Date.now() - t0)) : ms);
    };
    EV.forEach(function (t) { window.addEventListener(t, pacu, { passive: true, capture: true }); });
    setTimeout(pacu, D.pratinjau ? 0 : 1300);
})();
