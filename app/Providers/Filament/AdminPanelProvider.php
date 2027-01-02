<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Dashboard;
use Filament\View\PanelsRenderHook;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('AkarTanah')
            ->favicon(asset('favicon.ico'))
            ->colors([
                // Skala hijau AkarTanah; 600 = hijau utama tombol (#2D4F3E)
                'primary' => [
                    50 => '#F1F5EE', 100 => '#E2EBDC', 200 => '#C4D6BC', 300 => '#9DBB96', 400 => '#6F9A72',
                    500 => '#4A7A57', 600 => '#2D4F3E', 700 => '#24402F', 800 => '#1C3324', 900 => '#15271B', 950 => '#0C170F',
                ],
                'success' => [
                    50 => '#F1F7EC', 100 => '#E0EED5', 200 => '#C3DEAE', 300 => '#9CC77D', 400 => '#75AC55',
                    500 => '#5E9447', 600 => '#376B28', 700 => '#2E5A22', 800 => '#26491D', 900 => '#1F3B18', 950 => '#10200C',
                ],
                'warning' => Color::Amber,
                'danger' => [
                    50 => '#FBF1EC', 100 => '#F6DFD4', 200 => '#EDBDA8', 300 => '#E0957A', 400 => '#D06F4F',
                    500 => '#C25F3A', 600 => '#A9461F', 700 => '#8C3918', 800 => '#6F2E15', 900 => '#562512', 950 => '#2F130A',
                ],
                'gray' => Color::Stone,
            ])
            ->darkMode(true)
            // Pindah halaman tanpa memuat ulang menu, header, CSS, dan JS (Livewire navigate); tautan dimuat lebih dulu saat disorot
            ->spa(hasPrefetching: true)
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->databaseNotifications(false)
            ->navigationGroups([
                // Grup berikon: sub menu tampil sebagai pohon; saat menu diciutkan, ikon grup membuka daftar sub menu
                // Urutan mengikuti alur bisnis: jual → pasarkan → katalog → beli → simpan → produksi → keuangan → SDM → konten → layanan → laporan
                \Filament\Navigation\NavigationGroup::make('Penjualan')->icon(\Filament\Support\Icons\Heroicon::OutlinedShoppingCart),
                \Filament\Navigation\NavigationGroup::make('Pemasaran')->icon(\Filament\Support\Icons\Heroicon::OutlinedMegaphone),
                \Filament\Navigation\NavigationGroup::make('Katalog')->icon(\Filament\Support\Icons\Heroicon::OutlinedSquares2x2),
                \Filament\Navigation\NavigationGroup::make('Pembelian')->icon(\Filament\Support\Icons\Heroicon::OutlinedTruck),
                \Filament\Navigation\NavigationGroup::make('Gudang')->icon(\Filament\Support\Icons\Heroicon::OutlinedArchiveBox),
                \Filament\Navigation\NavigationGroup::make('Produksi')->icon(\Filament\Support\Icons\Heroicon::OutlinedWrenchScrewdriver),
                \Filament\Navigation\NavigationGroup::make('Pembibitan')->icon('at-bibit'),
                \Filament\Navigation\NavigationGroup::make('Keuangan')->icon(\Filament\Support\Icons\Heroicon::OutlinedBanknotes),
                \Filament\Navigation\NavigationGroup::make('SDM')->icon(\Filament\Support\Icons\Heroicon::OutlinedUserGroup),
                \Filament\Navigation\NavigationGroup::make('Konten')->icon(\Filament\Support\Icons\Heroicon::OutlinedNewspaper),
                \Filament\Navigation\NavigationGroup::make('Layanan pelanggan')->icon(\Filament\Support\Icons\Heroicon::OutlinedLifebuoy),
                \Filament\Navigation\NavigationGroup::make('Laporan')->icon(\Filament\Support\Icons\Heroicon::OutlinedChartBar),
                \Filament\Navigation\NavigationGroup::make('Pengaturan')->icon(\Filament\Support\Icons\Heroicon::OutlinedCog6Tooth),
            ])
            ->navigationItems([
                \Filament\Navigation\NavigationItem::make('Hutang')
                    ->group('Pembelian')->sort(3)
                    ->badge(fn () => \App\Filament\Support\Lencana::hutang(), color: 'danger')->icon(\Filament\Support\Icons\Heroicon::OutlinedReceiptPercent)
                    ->url(fn (): string => \App\Filament\Resources\Purchases\PurchaseResource::getUrl('index', ['tab' => 'hutang']))
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.purchases.index') && request()->query('tab') === 'hutang')
                    ->visible(fn (): bool => \App\Support\Stok::bolehLihatHarga()),
                // Pintasan ke laporan keuangan (halamannya tetap di menu Keuangan)
                \Filament\Navigation\NavigationItem::make('Keuangan (laba rugi & neraca)')
                    ->group('Laporan')->sort(4)->icon(\Filament\Support\Icons\Heroicon::OutlinedPresentationChartLine)
                    ->url(fn (): string => \App\Filament\Pages\LaporanKeuangan::getUrl())
                    ->isActiveWhen(fn (): bool => false)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('keuangan.lihat')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->font('Plus Jakarta Sans', url: asset('css/admin-font.css'), provider: \Filament\FontProviders\LocalFontProvider::class)
            ->defaultAvatarProvider(\App\Filament\Support\AvatarInisial::class)
            ->sidebarWidth('16.5rem')
            ->maxContentWidth('full')
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => new \Illuminate\Support\HtmlString('<script>try{document.cookie="at_layar="+(innerWidth<640?"hp":"lebar")+";path=/;max-age=31536000;samesite=lax"}catch(e){}</script>'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new \Illuminate\Support\HtmlString('<script src="'.asset('js/admin-menu.js').'?v='.@filemtime(public_path('js/admin-menu.js')).'" defer></script>'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => '<link rel="stylesheet" href="'.asset('css/akartanah.css').'?v='.@filemtime(public_path('css/akartanah.css')).'">')
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.hooks.ikon-submenu'))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.hooks.logo'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('filament.hooks.tombol-tema'))
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
