<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Buku mutasi stok. Tidak pernah diubah atau dihapus; kesalahan dibetulkan dengan mutasi pembalik. */
class StockMovement extends Model
{
    protected $table = 'stock_movements';

    protected $guarded = ['id'];

    public const JENIS = [
        'Pembelian masuk', 'Retur ke pemasok', 'Pakai produksi', 'Hasil produksi', 'Penjualan', 'Batal jual',
        'Transfer keluar', 'Transfer masuk', 'Penyesuaian', 'Opname', 'Rusak', 'Pakai pembibitan', 'Hasil pembibitan',
    ];

    protected function casts(): array
    {
        return ['moved_on' => 'date', 'qty' => 'decimal:3', 'unit_cost' => 'decimal:2', 'balance_after' => 'decimal:3'];
    }

    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reference(): MorphTo { return $this->morphTo(); }
}
