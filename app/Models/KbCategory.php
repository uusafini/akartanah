<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KbCategory extends Model
{
    protected $table = 'kb_categories';

    protected $guarded = ['id'];

    public function items(): HasMany { return $this->hasMany(KbItem::class); }
}
