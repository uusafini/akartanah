/*
 * Dialog konfirmasi AkarTanah untuk dashboard.
 * - window.atKonfirmasi({judul, isi, ya, tidak, nada}) → Promise<boolean>
 *   nada: 'peringatan' (kuning, bawaan) atau 'bahaya' (merah bata).
 * - Menggantikan confirm() bawaan browser pada peringatan "perubahan belum disimpan" saat pindah halaman,
 *   sehingga tampil di tengah layar dengan gaya AkarTanah.
 * Catatan: saat tab ditutup atau halaman dimuat ulang, browser tetap memakai peringatan bawaannya sendiri
 * (aturan keamanan browser, tidak bisa diganti halaman web).
 */
(function () {
    if (window.atKonfirmasi) return;

    var IKON = {
        peringatan: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>',
        bahaya: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>'
    };

    function el(tag, cls, html) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (html != null) e.innerHTML = html;
        return e;
    }

    var antre = Promise.resolve();

    window.atKonfirmasi = function (opsi) {
        // satu dialog pada satu waktu
        var hasil = antre.then(function () { return tampilkan(opsi || {}); });
        antre = hasil.catch(function () {});
        return hasil;
    };

    function tampilkan(o) {
        return new Promise(function (selesai) {
            var nada = o.nada === 'bahaya' ? 'bahaya' : 'peringatan';
            var id = 'at-dlg-' + Math.random().toString(36).slice(2, 8);
            var sebelumnya = document.activeElement;

            var latar = el('div', 'at-dlg');
            latar.setAttribute('data-nada', nada);
            var kartu = el('div', 'at-dlg-kartu');
            kartu.setAttribute('role', 'alertdialog');
            kartu.setAttribute('aria-modal', 'true');
            kartu.setAttribute('aria-labelledby', id + '-j');
            kartu.setAttribute('aria-describedby', id + '-i');

            var ikon = el('div', 'at-dlg-ikon', IKON[nada]);
            var judul = el('h2', 'at-dlg-judul'); judul.id = id + '-j'; judul.textContent = o.judul || 'Yakin?';
            var isi = el('p', 'at-dlg-isi'); isi.id = id + '-i'; isi.textContent = o.isi || '';
            var tombol = el('div', 'at-dlg-tombol');
            var tidak = el('button', 'at-dlg-btn at-dlg-btn-2'); tidak.type = 'button'; tidak.textContent = o.tidak || 'Batal';
            var ya = el('button', 'at-dlg-btn at-dlg-btn-1'); ya.type = 'button'; ya.textContent = o.ya || 'Lanjutkan';
            tombol.append(tidak, ya);
            kartu.append(ikon, judul, isi, tombol);
            latar.append(kartu);
            document.body.append(latar);
            document.documentElement.classList.add('at-dlg-kunci');

            requestAnimationFrame(function () { latar.classList.add('is-open'); });
            // pilihan aman (tetap di halaman) yang mendapat fokus pertama
            tidak.focus({ preventScroll: true });

            function tutup(nilai) {
                document.removeEventListener('keydown', tombolKeyboard, true);
                latar.classList.remove('is-open');
                document.documentElement.classList.remove('at-dlg-kunci');
                var hapus = function () { latar.remove(); };
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) hapus(); else setTimeout(hapus, 160);
                if (sebelumnya && sebelumnya.focus && !nilai) { try { sebelumnya.focus({ preventScroll: true }); } catch (e) {} }
                selesai(nilai);
            }

            function tombolKeyboard(e) {
                if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); tutup(false); return; }
                if (e.key === 'Tab') {
                    // fokus tetap di dalam dialog
                    var daftar = [tidak, ya];
                    var i = daftar.indexOf(document.activeElement);
                    e.preventDefault();
                    daftar[(i + (e.shiftKey ? -1 : 1) + daftar.length) % daftar.length].focus();
                }
            }

            document.addEventListener('keydown', tombolKeyboard, true);
            tidak.addEventListener('click', function () { tutup(false); });
            ya.addEventListener('click', function () { tutup(true); });
            latar.addEventListener('mousedown', function (e) { if (e.target === latar) tutup(false); });
        });
    }

    /* Peringatan "perubahan belum disimpan" saat pindah halaman (mode SPA Filament). */
    window.setUpFilamentSpaModeUnsavedDataChangesAlert = function (cfg) {
        var $wire = cfg.$wire;
        var komponen = cfg.resolveLivewireComponentUsing;
        var lewati = false;

        var adaPerubahan = function () {
            if ($wire && $wire.__instance && $wire.__instance.effects && $wire.__instance.effects.redirect) return false;
            return window.jsMd5(JSON.stringify($wire.data).replace(/\\/g, '')) !== $wire.savedDataHash;
        };

        var saatPindah = function (e) {
            if (lewati || typeof komponen() === 'undefined' || !adaPerubahan()) return;
            e.preventDefault();
            var tujuan = e.detail && e.detail.url ? String(e.detail.url) : null;
            window.atKonfirmasi({
                judul: 'Perubahan belum disimpan',
                isi: 'Ada perubahan di halaman ini yang belum disimpan. Jika halaman ditinggalkan sekarang, perubahan tersebut akan hilang.',
                tidak: 'Tetap di halaman ini',
                ya: 'Tinggalkan halaman',
                nada: 'peringatan'
            }).then(function (ok) {
                if (!ok || !tujuan) return;
                lewati = true;
                window.Livewire.navigate(tujuan);
            });
        };

        var saatTutupTab = function (e) {
            if (lewati || !adaPerubahan()) return;
            e.preventDefault();
            e.returnValue = true;
        };

        document.addEventListener('livewire:navigate', saatPindah);
        window.addEventListener('beforeunload', saatTutupTab);
        $wire.__instance.addCleanup(function () {
            document.removeEventListener('livewire:navigate', saatPindah);
            window.removeEventListener('beforeunload', saatTutupTab);
        });
    };
})();
