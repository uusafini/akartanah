<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $table = 'warehouses';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Tarif overhead pembibitan: biaya bulanan ÷ 30 hari ÷ kapasitas bibit (Rp per bibit per hari). */
    public function tarifBibitHarian(): float
    {
        return (int) $this->nursery_capacity > 0 ? round((int) $this->nursery_overhead_monthly / 30 / (int) $this->nursery_capacity, 4) : 0.0;
    }

    public function branch(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Branch::class); }
}
