<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantProtocolItem extends Model
{
    protected $guarded = ['id'];

    public const KAPAN = ['Semai' => 'Saat semai / tanam', 'Sapih' => 'Saat sapih / pindah pot'];

    protected function casts(): array
    {
        return ['per_seedling' => 'decimal:4', 'loss_pct' => 'decimal:2'];
    }

    public function protocol(): BelongsTo { return $this->belongsTo(PlantProtocol::class, 'plant_protocol_id'); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }

    /** Kebutuhan untuk sejumlah bibit, termasuk susut. */
    public function kebutuhan(float $bibit): float
    {
        $susut = min(95, max(0, (float) $this->loss_pct)) / 100;

        return round($bibit * (float) $this->per_seedling / (1 - $susut), 3);
    }
}
