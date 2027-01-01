<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchasePayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(fn (PurchasePayment $p) => $p->user_id ??= auth()->id());
        static::saved(fn (PurchasePayment $p) => $p->purchase?->segarkanStatusBayar());
        static::deleted(fn (PurchasePayment $p) => $p->purchase?->segarkanStatusBayar());
    }

    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
