<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Opname: hitung fisik stok satu gudang. Selisih menjadi mutasi setelah disetujui. */
class StockCount extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'Draf'];

    protected function casts(): array
    {
        return ['counted_on' => 'date', 'approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (StockCount $c) {
            $c->number ??= static::nomorBaru();
            $c->created_by ??= auth()->id();
        });
    }

    public static function nomorBaru(): string
    {
        $awal = 'OP-'.now()->format('ym').'-';
        $akhir = static::query()->where('number', 'like', $awal.'%')->max('number');

        return $awal.str_pad((string) ((int) substr((string) $akhir, -3) + 1), 3, '0', STR_PAD_LEFT);
    }

    public function items(): HasMany { return $this->hasMany(StockCountItem::class)->orderBy('sort')->orderBy('id'); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }

    /** Bukukan selisih hitung fisik sebagai mutasi "Opname". Stok sistem dibaca saat disetujui. */
    public function setujui(): int
    {
        if ($this->terkunci()) {
            throw new \RuntimeException('Opname ini sudah '.strtolower($this->status).'.');
        }

        return \Illuminate\Support\Facades\DB::transaction(function () {
            $n = 0;
            foreach ($this->items()->with('item')->get() as $baris) {
                if ($baris->counted_qty === null) {
                    continue;
                }
                $sistem = (float) StockLevel::query()->where('item_id', $baris->item_id)->where('warehouse_id', $this->warehouse_id)->value('qty');
                $selisih = round((float) $baris->counted_qty - $sistem, 3);
                $baris->forceFill(['system_qty' => $sistem])->save();
                if ($selisih != 0.0) {
                    $harga = $selisih > 0 && (float) $baris->item->avg_cost <= 0 && $baris->unit_cost !== null ? (float) $baris->unit_cost : null;
                    \App\Support\Stok::catat($baris->item, $this->warehouse_id, $selisih, 'Opname', hargaPokok: $harga, sumber: $this,
                        catatan: trim('Opname '.$this->number.' '.($baris->note ?? '')), tanggal: $this->counted_on->toDateString(), bolehMinus: true);
                    $n++;
                }
            }
            $this->forceFill(['status' => 'Disetujui', 'approved_by' => auth()->id(), 'approved_at' => now()])->save();

            return $n;
        });
    }

    public function terkunci(): bool
    {
        return $this->status !== 'Draf';
    }
}
