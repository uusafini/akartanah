<div class="sticky top-0 sm:top-4 z-30 h-[64px] px-4 border-b border-[#E4DDCF] flex items-center justify-between gap-3 bg-[#FFFFFF] shrink-0">
    <div class="flex items-center gap-3 min-w-0">
        <a href="{{ $kembali }}" aria-label="Kembali" class="tap-target relative w-9 h-9 rounded-full bg-[#F6F4EE] border border-[#E4DDCF] text-[#2D4F3E] flex items-center justify-center shrink-0 at-hitb"><x-ikon nama="arrow-left" class="w-[18px] h-[18px]" /></a>
        <div class="min-w-0">
            <span class="text-[12px] font-semibold text-[#2D4F3E] leading-none inline-flex items-center gap-1"><x-ikon nama="badge-check" class="w-3.5 h-3.5" />Informasi resmi</span>
            <span class="text-[16px] font-bold text-[#242926] truncate block mt-0.5">Kabar AkarTanah</span>
        </div>
    </div>
    <button type="button" data-bagikan="{{ $bagikan }}" data-judul="{{ $judulBagikan ?? 'Kabar AkarTanah' }}" data-jenis="Kabar AkarTanah" data-gambar="{{ $gambarBagikan ?? '' }}" aria-label="Bagikan" class="tap-target relative w-9 h-9 rounded-full bg-[#F6F4EE] border border-[#E4DDCF] text-[#2D4F3E] flex items-center justify-center shrink-0 at-hitb"><x-ikon nama="share2" class="w-[18px] h-[18px]" /></button>
</div>
