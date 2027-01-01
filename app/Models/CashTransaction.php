<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashTransaction extends Model
{
    protected $guarded = ['id'];

    public const JENIS = ['Masuk' => 'Uang masuk', 'Keluar' => 'Uang keluar', 'Pindah' => 'Pindah dana'];

    protected function casts(): array
    {
        return ['date' => 'date', 'proofs' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (CashTransaction $t) => $t->created_by ??= auth()->id());
    }

    public function cashAccount(): BelongsTo { return $this->belongsTo(Account::class, 'cash_account_id'); }
    public function categoryAccount(): BelongsTo { return $this->belongsTo(Account::class, 'category_account_id'); }
    public function toAccount(): BelongsTo { return $this->belongsTo(Account::class, 'to_account_id'); }
    public function journal(): BelongsTo { return $this->belongsTo(Journal::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
