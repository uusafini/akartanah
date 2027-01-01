<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    protected $table = 'articles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'steps' => 'array',
            'faq' => 'array',
            'references' => 'array',
            'related_products' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public const STATUS = ['Draf' => 'Draf', 'Perlu ditinjau' => 'Perlu ditinjau', 'Terbit' => 'Terbit', 'Diarsipkan' => 'Diarsipkan'];
}
