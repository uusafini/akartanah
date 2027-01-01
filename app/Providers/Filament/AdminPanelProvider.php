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
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications(false)
            ->navigationGroups(['Penjualan', 'Katalog', 'Persediaan', 'Pembelian', 'Produksi & mutu', 'Konten', 'Chat & AI', 'Pengaturan'])
            ->navigationItems([
                \Filament\Navigation\NavigationItem::make('Hutang')
                    ->group('Pembelian')->sort(3)->icon(\Filament\Support\Icons\Heroicon::OutlinedReceiptPercent)
                    ->url(fn (): string => \App\Filament\Resources\Purchases\PurchaseResource::getUrl('index', ['tab' => 'hutang']))
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.purchases.index') && request()->query('tab') === 'hutang')
                    ->visible(fn (): bool => \App\Support\Stok::bolehLihatHarga()),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->font('Plus Jakarta Sans')
            ->sidebarWidth('16.5rem')
            ->maxContentWidth('full')
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => '<link rel="stylesheet" href="'.asset('css/akartanah.css').'?v='.@filemtime(public_path('css/akartanah.css')).'">')
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.hooks.sapaan'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.hooks.sidebar-kaki'))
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
