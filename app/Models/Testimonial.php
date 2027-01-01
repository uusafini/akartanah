<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    protected $table = 'testimonials';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'consent' => 'boolean',
            'received_at' => 'date',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
