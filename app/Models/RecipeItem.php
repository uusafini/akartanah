<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:3'];
    }

    public function recipe(): BelongsTo { return $this->belongsTo(Recipe::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
