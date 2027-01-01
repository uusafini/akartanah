<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $table = 'pages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'sections' => 'array',
            'is_legal' => 'boolean',
            'show_in_footer' => 'boolean',
        ];
    }
}
