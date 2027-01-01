{{-- Ikon sub menu: Filament tidak menampilkan ikon item di grup berikon, jadi ikonnya dipasang lewat CSS (mask SVG) per tautan. --}}
@php
    $aturan = [];
    foreach (\Filament\Facades\Filament::getNavigation() as $grup) {
        if (blank($grup->getIcon())) {
            continue;
        }
        foreach ($grup->getItems() as $item) {
            $ikon = $item->getIcon();
            $url = $item->getUrl();
            if (blank($ikon) || blank($url)) {
                continue;
            }
            $nama = $ikon instanceof \BackedEnum ? $ikon->value : (string) $ikon;
            try {
                $svg = (string) svg(str_contains($nama, '-') && ! str_starts_with($nama, 'heroicon-') && ! str_starts_with($nama, 'at-') ? 'heroicon-'.$nama : $nama)->toHtml();
            } catch (\Throwable $e) {
                continue;
            }
            $svg = str_replace('currentColor', 'black', preg_replace('/\s+/', ' ', $svg));
            $aturan[] = '.fi-sidebar-group-items a.fi-sidebar-item-btn[href="'.e($url).'"]{--at-ikon-sub:url("data:image/svg+xml;base64,'.base64_encode($svg).'")}';
        }
    }
@endphp
@if ($aturan)
<style id="at-ikon-submenu">{!! implode("\n", $aturan) !!}</style>
@endif
