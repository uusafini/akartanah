<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Ikon khusus AkarTanah (resources/svg), dipakai dengan awalan at-, mis. at-bibit
        $this->callAfterResolving(\BladeUI\Icons\Factory::class, fn (\BladeUI\Icons\Factory $f) => $f->add('akartanah', ['path' => resource_path('svg'), 'prefix' => 'at']));
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pesan konfirmasi hapus yang jelas: bisa dipulihkan (arsip) atau hilang permanen.
        $bisaPulih = fn ($action) => ($m = $action->getModel()) && in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($m), true);
        \Filament\Actions\DeleteAction::configureUsing(fn (\Filament\Actions\DeleteAction $a) => $a->modalDescription(fn () => $bisaPulih($a)
            ? 'Data dipindahkan ke arsip dan masih bisa dipulihkan bila diperlukan.'
            : 'Data akan dihapus permanen dan tidak bisa dikembalikan.'));
        \Filament\Actions\DeleteBulkAction::configureUsing(fn (\Filament\Actions\DeleteBulkAction $a) => $a->modalDescription(fn () => $bisaPulih($a)
            ? 'Data yang dipilih dipindahkan ke arsip dan masih bisa dipulihkan bila diperlukan.'
            : 'Data yang dipilih akan dihapus permanen dan tidak bisa dikembalikan.'));
        \Filament\Actions\ForceDeleteAction::configureUsing(fn (\Filament\Actions\ForceDeleteAction $a) => $a->modalDescription('Data akan dihapus permanen dari arsip dan tidak bisa dikembalikan.'));
        \Filament\Actions\ForceDeleteBulkAction::configureUsing(fn (\Filament\Actions\ForceDeleteBulkAction $a) => $a->modalDescription('Data yang dipilih akan dihapus permanen dari arsip dan tidak bisa dikembalikan.'));

        // Log aktivitas: perubahan data utama, login/logout/gagal
        \App\Support\Aktivitas::daftarkan();
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, fn ($e) => \App\Support\Aktivitas::login('login', $e->user));
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, fn ($e) => $e->user ? \App\Support\Aktivitas::login('logout', $e->user) : null);
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class, fn ($e) => \App\Support\Aktivitas::login('login_gagal', null, (string) ($e->credentials['email'] ?? '')));

        // Keuangan: jurnal otomatis dari transaksi operasional (galat dicatat di log, tidak menggagalkan transaksi)
        $P = \App\Support\Pembukuan::class;
        \App\Models\StockMovement::created(fn ($m) => $P::aman(fn () => $P::mutasiStok($m)));
        \App\Models\StockMovement::deleted(fn ($m) => $P::aman(fn () => $P::hapus('stok:'.$m->id)));
        \App\Models\Order::saved(fn ($o) => $P::aman(fn () => $P::pesanan($o)));
        \App\Models\Order::deleted(fn ($o) => $P::aman(fn () => $P::pesanan($o)));
        \App\Models\PurchasePayment::saved(fn ($p) => $P::aman(fn () => $P::pembayaranBeli($p)));
        \App\Models\PurchasePayment::deleted(fn ($p) => $P::aman(fn () => $P::hapus('bayarbeli:'.$p->id)));
        \App\Models\Purchase::saved(fn ($b) => $P::aman(fn () => $P::penyesuaianBeli($b)));
        \App\Models\FixedAsset::saved(fn ($a) => $P::aman(fn () => $P::aset($a)));
        \App\Models\FixedAsset::deleted(fn ($a) => $P::aman(fn () => \App\Models\Journal::query()->where('source_key', 'like', 'aset:'.$a->id.':%')->orWhere('source_key', 'like', 'susut:'.$a->id.':%')->get()->each->delete()));
        \App\Models\CashTransaction::deleted(fn ($t) => $P::aman(fn () => $P::hapus('kas:'.$t->id)));

        // Superadmin boleh semua; peran lain mengikuti izin di database.
        Gate::before(fn ($user) => $user->hasRole('Superadmin') ? true : null);

        // Dashboard: tabel ditumpuk rapi di HP, tombol Ubah per baris cukup ikon (baris sudah bisa diklik)
        \Filament\Tables\Table::configureUsing(fn (\Filament\Tables\Table $table) => $table->stackedOnMobile());
        \Filament\Actions\EditAction::configureUsing(fn (\Filament\Actions\EditAction $action) => $action->iconButton()->tooltip('Ubah'));
        \Filament\Actions\ViewAction::configureUsing(fn (\Filament\Actions\ViewAction $action) => $action->iconButton()->tooltip('Lihat'));

        // Tombol Simpan/Batal menempel di bawah layar pada formulir
        \Filament\Pages\BasePage::stickyFormActions();

        // Catat login terakhir pengguna dashboard
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            if ($e->user instanceof \App\Models\User) {
                $e->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        // Di hosting: semua tautan memakai https bila APP_URL https (hindari konten campuran di belakang proxy).
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
