<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $table = 'customers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'marketing_consent' => 'boolean',
            'consent_at' => 'datetime',
        ];
    }

    public function orders(): HasMany { return $this->hasMany(Order::class); }
}
