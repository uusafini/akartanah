<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class KbItem extends Model
{
    use SoftDeletes;

    protected $table = 'kb_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'keywords' => 'array',
            'personas' => 'array',
            'important' => 'boolean',
            'valid_until' => 'date',
            'verified_at' => 'date',
        ];
    }

    public function category(): BelongsTo { return $this->belongsTo(KbCategory::class, 'kb_category_id'); }
}
