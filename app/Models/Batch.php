<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Batch extends Model
{
    protected $table = 'batches';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'produced_at' => 'date',
            'extra_tests' => 'array',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
