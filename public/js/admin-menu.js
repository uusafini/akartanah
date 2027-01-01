/*
 * Dashboard berpindah halaman tanpa memuat ulang (SPA Filament). Posisi gulir menu kiri
 * disimpan sebelum pindah dan dikembalikan sesudahnya, supaya menu tidak melompat.
 */
(function () {
    var KUNCI = 'at:gulir-menu', simpanan = null;
    function nav() { return document.querySelector('.fi-sidebar .fi-sidebar-nav'); }
    document.addEventListener('livewire:navigate', function () {
        var n = nav(); if (!n) return;
        simpanan = n.scrollTop;
        try { sessionStorage.setItem(KUNCI, String(simpanan)); } catch (e) {}
    });
    function pulihkan() {
        var n = nav(); if (!n) return;
        var v = simpanan;
        if (v === null) { try { v = parseFloat(sessionStorage.getItem(KUNCI)); } catch (e) {} }
        if (v === null || isNaN(v)) return;
        n.scrollTop = v;
        requestAnimationFrame(function () { n.scrollTop = v; });
    }
    document.addEventListener('livewire:navigated', pulihkan);
    // Saat memuat ulang penuh (F5), pakai posisi terakhir juga
    window.addEventListener('beforeunload', function () { var n = nav(); if (n) try { sessionStorage.setItem(KUNCI, String(n.scrollTop)); } catch (e) {} });
})();

/*
 * Menu akordeon: semua grup tertutup, kecuali grup halaman yang sedang dibuka.
 * Membuka satu grup menutup grup lainnya.
 */
(function () {
    function labelGrup() {
        return Array.prototype.map.call(document.querySelectorAll('.fi-sidebar .fi-sidebar-group[data-group-label]'), function (g) { return g.getAttribute('data-group-label'); }).filter(Boolean);
    }
    function grupAktif() {
        var a = document.querySelector('.fi-sidebar .fi-sidebar-group-items .fi-sidebar-item.fi-active');
        var g = a && a.closest('.fi-sidebar-group[data-group-label]');
        return g ? g.getAttribute('data-group-label') : null;
    }
    function pasang() {
        if (!window.Alpine || !Alpine.store('sidebar')) return;
        var s = Alpine.store('sidebar');
        if (!s.__akordeon) {
            s.__akordeon = true;
            s.toggleCollapsedGroup = function (label) {
                var tutup = this.collapsedGroups || [];
                this.collapsedGroups = tutup.indexOf(label) > -1
                    ? labelGrup().filter(function (l) { return l !== label; })
                    : tutup.concat(label);
            };
        }
        var aktif = grupAktif();
        s.collapsedGroups = labelGrup().filter(function (l) { return l !== aktif; });
    }
    document.addEventListener('alpine:initialized', pasang);
    document.addEventListener('livewire:navigated', function () { setTimeout(pasang, 0); });
})();
