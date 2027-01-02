<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cabang: Kantor Pusat dan cabang operasional (produksi, penjualan, gudang, titik stok). Laba rugi dihitung per cabang. */
class Branch extends Model
{
    protected $guarded = ['id'];

    public const FUNGSI = ['manajemen' => 'Manajemen', 'produksi' => 'Produksi', 'penjualan' => 'Penjualan', 'gudang' => 'Gudang', 'titik stok' => 'Titik stok', 'kebun' => 'Kebun / pembibitan'];

    protected function casts(): array
    {
        return ['functions' => 'array', 'is_active' => 'boolean'];
    }

    public function warehouses(): HasMany { return $this->hasMany(Warehouse::class); }
    public function employees(): HasMany { return $this->hasMany(Employee::class); }
    public function head(): BelongsTo { return $this->belongsTo(Employee::class, 'head_employee_id'); }

    /** Cabang Kantor Pusat (dari pengaturan, atau cabang pertama berjenis Pusat). */
    public static function pusatId(): ?int
    {
        return once(fn () => (int) (Setting::ambil('cabang_pusat') ?: static::query()->where('type', 'Pusat')->value('id')) ?: null);
    }

    /** @return array<int,string> */
    public static function pilihan(): array
    {
        return static::query()->where('is_active', true)->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all();
    }
}
