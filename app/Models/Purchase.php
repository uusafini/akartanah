<?php

namespace App\Models;

use App\Support\Stok;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Nota pembelian. Alur: buat nota → Terima barang (boleh sebagian) → catat pembayaran.
 * Setelah ada barang diterima, isi dan biaya nota terkunci agar harga pokok yang sudah dibukukan tidak berubah.
 */
class Purchase extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['receive_status' => 'Belum diterima', 'payment_status' => 'Belum bayar', 'is_cancelled' => false, 'paid' => 0];

    public const CARA_BAYAR = ['Transfer' => 'Transfer', 'Tunai' => 'Tunai', 'Giro' => 'Giro', 'Lainnya' => 'Lainnya'];

    protected function casts(): array
    {
        return ['purchased_on' => 'date', 'due_on' => 'date', 'is_cancelled' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Purchase $p) {
            $p->number ??= static::nomorBaru();
            $p->created_by ??= auth()->id();
        });
    }

    public static function nomorBaru(): string
    {
        $awal = 'PB-'.now()->format('ym').'-';
        $akhir = static::query()->where('number', 'like', $awal.'%')->max('number');

        return $awal.str_pad((string) ((int) substr((string) $akhir, -4) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseItem::class)->orderBy('sort')->orderBy('id'); }
    public function payments(): HasMany { return $this->hasMany(PurchasePayment::class)->orderBy('paid_on')->orderBy('id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function sudahAdaDiterima(): bool
    {
        return $this->receive_status !== 'Belum diterima';
    }

    public function bisaDiubah(): bool
    {
        return ! $this->is_cancelled && ! $this->sudahAdaDiterima();
    }

    public function sisaBayar(): int
    {
        return max(0, (int) $this->total - (int) $this->paid);
    }

    /**
     * Hitung subtotal, total, dan harga pokok per satuan dasar tiap baris.
     * Ongkir + biaya lain − diskon dibagi ke baris menurut nilai barisnya. PPN tidak masuk harga pokok.
     */
    public function hitungUlang(): void
    {
        $baris = $this->items()->get();
        $subtotal = (int) round($baris->sum(fn (PurchaseItem $b) => (float) $b->qty * (float) $b->price));
        $tambahan = (int) $this->shipping + (int) $this->other_cost - (int) $this->discount;

        foreach ($baris as $b) {
            $nilai = (float) $b->qty * (float) $b->price;
            $bagian = $subtotal > 0 ? $tambahan * $nilai / $subtotal : 0;
            $dasar = (float) $b->qty * (float) $b->unit_factor;
            $b->forceFill(['unit_cost' => $dasar > 0 ? max(0, round(($nilai + $bagian) / $dasar, 2)) : 0])->saveQuietly();
        }

        $this->forceFill([
            'subtotal' => $subtotal,
            'total' => max(0, $subtotal + $tambahan + (int) $this->tax),
        ])->saveQuietly();
        $this->segarkanStatusBayar();
    }

    /**
     * Terima barang. $jumlah = [purchase_item_id => jumlah dalam satuan beli]. Kosong = terima semua sisa.
     * Setiap baris menjadi mutasi "Pembelian masuk" dengan harga pokok baris, dan HPP barang dihitung ulang.
     */
    public function terima(array $jumlah = [], ?string $tanggal = null): int
    {
        if ($this->is_cancelled) {
            throw new RuntimeException('Nota ini sudah dibatalkan.');
        }

        return DB::transaction(function () use ($jumlah, $tanggal) {
            $n = 0;
            foreach ($this->items()->with('item')->lockForUpdate()->get() as $b) {
                $sisa = round((float) $b->qty - (float) $b->received_qty, 3);
                $terima = array_key_exists($b->id, $jumlah) ? round((float) $jumlah[$b->id], 3) : $sisa;
                if ($terima <= 0) {
                    continue;
                }
                if ($terima > $sisa) {
                    throw new RuntimeException("Jumlah diterima untuk {$b->item->name} melebihi sisa ({$sisa} {$b->unit_name}).");
                }
                Stok::catat($b->item, $this->warehouse_id, $terima * (float) $b->unit_factor, 'Pembelian masuk',
                    hargaPokok: (float) $b->unit_cost, sumber: $this,
                    catatan: trim($this->number.' · '.$this->supplier?->name.' · '.Item::angka($terima).' '.$b->unit_name),
                    tanggal: $tanggal ?? today()->toDateString());
                $b->forceFill(['received_qty' => round((float) $b->received_qty + $terima, 3)])->saveQuietly();
                $n++;
            }
            $this->segarkanStatusTerima();
            \App\Support\Aktivitas::aksi('Pembelian', 'Terima barang nota '.$this->number, $this, ['Status terima' => $this->receive_status]);

            return $n;
        });
    }

    public function segarkanStatusTerima(): void
    {
        $baris = $this->items()->get();
        $diterima = $baris->sum(fn ($b) => (float) $b->received_qty);
        $semua = $baris->every(fn ($b) => (float) $b->received_qty >= (float) $b->qty);
        $this->forceFill(['receive_status' => $diterima <= 0 ? 'Belum diterima' : ($semua ? 'Diterima' : 'Sebagian')])->saveQuietly();
        \App\Support\Pembukuan::aman(fn () => \App\Support\Pembukuan::penyesuaianBeli($this));
    }


    public function segarkanStatusBayar(): void
    {
        $dibayar = (int) $this->payments()->sum('amount');
        $status = match (true) {
            $dibayar <= 0 => 'Belum bayar',
            $dibayar >= (int) $this->total => 'Lunas',
            default => 'Sebagian',
        };
        $this->forceFill(['paid' => $dibayar, 'payment_status' => $status])->saveQuietly();
    }
}
