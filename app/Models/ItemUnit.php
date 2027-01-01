<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satuan beli, mis. 1 karung = 25 kg. */
class ItemUnit extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['factor' => 'decimal:3'];
    }

    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
