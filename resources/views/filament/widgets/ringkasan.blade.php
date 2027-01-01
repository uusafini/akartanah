@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-widgets::widget class="at-ringkasan">
    {{-- Strip chat langsung: tersambung di fase Chat AI --}}
    <div class="at-strip">
        <span class="at-dot" aria-hidden="true"></span>
        <div class="at-strip-isi">
            <strong>Chat langsung belum tersambung</strong>
            <span>{{ $personaAktif }} persona aktif · {{ $kbAktif }} item basis pengetahuan siap dipakai bot saat chat diaktifkan</span>
        </div>
    </div>

    <div class="at-kartu-grid">
        @if ($lihatUang)
            <div class="at-kartu">
                <div class="at-kartu-kepala">
                    <span>Nilai pesanan</span>
                    <x-filament::icon :icon="Heroicon::OutlinedBanknotes" class="at-ikon" />
                </div>
                <div class="at-angka">{{ $rp($ini) }}</div>
                <div class="at-ket">
                    <span @class(['at-pil', 'at-pil-naik' => $perubahan > 0, 'at-pil-turun' => $perubahan < 0])>{{ $perubahan > 0 ? '+' : '' }}{{ $perubahan }}%</span>
                    bulan ini vs bulan lalu
                </div>
            </div>
            <div class="at-kartu">
                <div class="at-kartu-kepala">
                    <span>Perlu diproses</span>
                    <x-filament::icon :icon="Heroicon::OutlinedArchiveBox" class="at-ikon" />
                </div>
                <div class="at-angka">{{ $perluProses }}</div>
                <div class="at-ket">
                    <span @class(['at-pil', 'at-pil-aman' => ! $perluProses])>{{ $perluProses ? 'Kemas' : 'Aman' }}</span>
                    {{ $konfirmasi ? $konfirmasi.' baru · ' : '' }}{{ $menungguBayar }} menunggu bayar
                </div>
            </div>
        @endif
        <div class="at-kartu">
            <div class="at-kartu-kepala">
                <span>Produk aktif</span>
                <x-filament::icon :icon="Heroicon::OutlinedShoppingBag" class="at-ikon" />
            </div>
            <div class="at-angka">{{ $produkAktif }}</div>
            <div class="at-ket"><span class="at-pil">{{ $produkUji }}</span> produk uji pasar</div>
        </div>
        @if ($lihatPelanggan)
            <a href="{{ $urlPelanggan }}" wire:navigate class="at-kartu at-kartu-tautan-blok">
                <div class="at-kartu-kepala">
                    <span>Pelanggan baru</span>
                    <x-filament::icon :icon="Heroicon::OutlinedUserGroup" class="at-ikon" />
                </div>
                <div class="at-angka">{{ $pelangganBaru }}</div>
                <div class="at-ket"><span class="at-pil">{{ $pelangganTotal }}</span> pelanggan · 30 hari terakhir</div>
            </a>
        @else
            <div class="at-kartu">
                <div class="at-kartu-kepala">
                    <span>Basis pengetahuan</span>
                    <x-filament::icon :icon="Heroicon::OutlinedBookOpen" class="at-ikon" />
                </div>
                <div class="at-angka">{{ $kbAktif }}</div>
                <div class="at-ket"><span class="at-pil at-pil-aman">Aktif</span> item untuk jawaban bot</div>
            </div>
        @endif
    </div>

    <div class="at-baris">
        @if ($lihatUang)
            <section class="at-kartu at-grafik">
                <div class="at-grafik-utama">
                    <h2 class="at-judul">Nilai pesanan per bulan</h2>
                    <div class="at-angka">{{ $rp($ini) }}</div>
                    <div class="at-ket">
                        <span @class(['at-pil', 'at-pil-naik' => $perubahan > 0, 'at-pil-turun' => $perubahan < 0])>{{ $perubahan > 0 ? '+' : '' }}{{ $perubahan }}%</span>
                        bulan ini vs bulan lalu
                    </div>
                    @if ($jumlah12 > 0)
                    <div class="at-batang" role="img" aria-label="Nilai pesanan 12 bulan terakhir">
                        @foreach ($grafik as $b)
                            <div class="at-batang-kol" title="{{ $b['label'] }}: {{ $rp($b['nilai']) }} · {{ $b['jumlah'] }} pesanan">
                                <div class="at-batang-isi">
                                    <span @class(['at-batang-bar', 'at-batang-kini' => $loop->last]) style="height: {{ max(6, round($b['nilai'] / $puncak * 100)) }}%"></span>
                                </div>
                                <span class="at-batang-label">{{ $b['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    @else
                    <div class="at-grafik-kosong">
                        <p>Grafik muncul setelah ada pesanan pertama. Bagikan katalog ke pelanggan lewat WhatsApp untuk mulai menerima pesanan.</p>
                        <a href="{{ $urlKatalog }}" target="_blank" rel="noopener">Buka katalog di website</a>
                    </div>
                    @endif
                </div>
                @if ($jumlah12 > 0)
                <aside class="at-grafik-samping">
                    <h3>Ringkasan 12 bulan</h3>
                    <p>
                        Tercatat {{ $rp($total12) }} dari {{ $jumlah12 }} pesanan.
                        Bulan terbaik: {{ $terbaik ? $terbaik['label'].' ('.$rp($terbaik['nilai']).')' : 'belum ada' }}.
                    </p>
                </aside>
                @endif
            </section>
        @endif

        <section class="at-kartu at-perhatian">
            <h2 class="at-judul">
                <x-filament::icon :icon="Heroicon::OutlinedSparkles" class="at-ikon" />
                Perlu perhatian
            </h2>
            @forelse ($perhatian as $p)
                @if ($p['url'])
                    <a href="{{ $p['url'] }}" wire:navigate class="at-perhatian-item">{{ $p['teks'] }}</a>
                @else
                    <div class="at-perhatian-item">{{ $p['teks'] }}</div>
                @endif
            @empty
                <p class="at-ket-lepas">Semua pesanan, tulisan, dan stok sudah tertangani.</p>
            @endforelse
        </section>
    </div>
</x-filament-widgets::widget>
