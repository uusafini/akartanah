{{-- Lembar "Bagikan" (seperti prototipe). Diisi JavaScript dari tombol [data-bagikan]. --}}
<div id="at-bagikan" role="dialog" aria-modal="true" aria-labelledby="at-bagikan-judul" class="fixed inset-0 z-[85]" hidden>
    <button type="button" data-tutup-bagikan aria-label="Tutup" class="absolute inset-0 w-full h-full bg-black/45 cursor-default"></button>
    <div class="at-bg-lembar absolute bottom-0 sm:bottom-4 left-1/2 -translate-x-1/2 w-full max-w-[480px] bg-[#F6F4EE] rounded-t-[28px] sm:rounded-b-[34px] px-4 pt-2.5 pb-5 space-y-4 shadow-2xl">
        <div class="w-10 h-1 rounded-full bg-[#E4DDCF] mx-auto" aria-hidden="true"></div>
        <div class="flex items-center justify-between">
            <h2 id="at-bagikan-judul" class="text-[18px] font-bold text-[#242926]">Bagikan</h2>
            <button type="button" data-tutup-bagikan aria-label="Tutup" class="tap-target relative w-9 h-9 rounded-full bg-[#FFFFFF] text-[#242926] flex items-center justify-center at-hitb">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
            </button>
        </div>
        <div class="p-2.5 rounded-xl bg-[#FFFFFF] border border-[#E4DDCF] flex items-center gap-3">
            <img data-bg-gambar src="{{ asset('img/situs/ikon-192.png') }}" alt="" width="56" height="56" class="w-14 h-14 rounded-lg object-cover shrink-0 bg-[#ECE7DC]">
            <div class="flex-1 min-w-0">
                <span data-bg-jenis class="text-[12px] font-semibold text-[#2D4F3E] block">AkarTanah</span>
                <span data-bg-judul class="text-[14px] font-semibold text-[#242926] leading-snug line-clamp-2"></span>
            </div>
        </div>
        @php
            $tujuan = [
                ['wa', 'WhatsApp', 'background-color:#1F8F4E', '<path d="M5 4h7a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3H8.4L5 16.2V13a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3z"></path><path d="M15 8h4a3 3 0 0 1 3 3v4a3 3 0 0 1-3 3v3.2L15.6 18H13a3 3 0 0 1-3-3v-2" style="stroke:#F3D9CC"></path><circle cx="6.2" cy="8.5" r="1" style="fill:#F3D9CC;stroke:none"></circle><circle cx="8.5" cy="8.5" r="1" style="fill:#F3D9CC;stroke:none"></circle><circle cx="10.8" cy="8.5" r="1" style="fill:#F3D9CC;stroke:none"></circle>'],
                ['fb', 'Facebook', 'background-color:#2F5BA8', '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path>'],
                ['x', 'X', 'background-color:#242926', null],
                ['tg', 'Telegram', 'background-color:#2A8BC9', '<path d="m22 2-7 20-4-9-9-4Z"></path><path d="M22 2 11 13"></path>'],
                ['li', 'LinkedIn', 'background-color:#2C6AA0', '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"></path><rect height="12" width="4" x="2" y="9"></rect><circle cx="4" cy="4" r="2"></circle>'],
                ['pin', 'Pinterest', 'background-color:#B8333A', '<line x1="12" x2="12" y1="17" y2="22"></line><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"></path>'],
                ['mail', 'Email', 'background-color:#6B3A1E', '<rect height="16" rx="2" width="20" x="2" y="4"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>'],
                ['ig', 'IG / TikTok', null, '<rect height="20" rx="5" ry="5" width="20" x="2" y="2"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"></line>'],
            ];
        @endphp
        <div class="grid grid-cols-4 gap-y-3.5 gap-x-2">
            @foreach ($tujuan as [$kode, $label, $warna, $ikon])
                <a href="#" data-bg-ke="{{ $kode }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-1.5">
                    <span @class(['w-12 h-12 rounded-full text-white flex items-center justify-center', 'bg-gradient-to-tr from-[#BA532D] via-[#B8333A] to-[#6B3A1E]' => ! $warna]) @if ($warna) style="{{ $warna }}" @endif>
                        @if ($ikon)
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon !!}</svg>
                        @else
                            <span class="w-5 h-5 flex items-center justify-center text-[18px] font-bold leading-none" aria-hidden="true">X</span>
                        @endif
                    </span>
                    <span @class(['text-[12px] text-[#242926]', 'text-center leading-tight' => $kode === 'ig'])>{{ $label }}</span>
                </a>
            @endforeach
        </div>
        <div class="flex gap-2">
            <button type="button" data-bg-salin class="flex-1 py-2.5 rounded-full border border-[#E4DDCF] bg-[#FFFFFF] text-[14px] font-semibold text-[#242926] inline-flex items-center justify-center gap-1.5 at-hit">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 17H7A5 5 0 0 1 7 7h2"></path><path d="M15 7h2a5 5 0 1 1 0 10h-2"></path><line x1="8" x2="16" y1="12" y2="12"></line></svg>
                <span>Salin tautan</span>
            </button>
            <button type="button" data-bg-lain hidden class="flex-1 py-2.5 rounded-full border border-[#E4DDCF] bg-[#FFFFFF] text-[14px] font-semibold text-[#242926] inline-flex items-center justify-center gap-1.5 at-hit">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"></path></svg>
                <span>Lainnya</span>
            </button>
        </div>
    </div>
</div>
