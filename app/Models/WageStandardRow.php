<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WageStandardRow extends Model
{
    protected $guarded = ['id'];

    public function standard(): BelongsTo
    {
        return $this->belongsTo(WageStandard::class, 'wage_standard_id');
    }

    public function label(): string
    {
        if (str_starts_with($this->target, 'P:')) {
            return Position::query()->find((int) substr($this->target, 2))?->name ?? 'Jabatan dihapus';
        }

        return Position::JENJANG[$this->target] ?? $this->target;
    }
}
