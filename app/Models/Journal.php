<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Journal extends Model
{
    protected $guarded = ['id'];

    public const JENIS = ['Saldo awal', 'Uang masuk', 'Uang keluar', 'Pindah dana', 'Otomatis', 'Penyusutan', 'Manual'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function lines(): HasMany { return $this->hasMany(JournalLine::class); }
    public function source(): MorphTo { return $this->morphTo(); }
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
