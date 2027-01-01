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
