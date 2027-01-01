<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Popup extends Model
{
    protected $table = 'popups';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'countdown' => 'boolean',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\PopupPromo::lupakan());
        static::deleted(fn () => \App\Support\PopupPromo::lupakan());
    }
}
