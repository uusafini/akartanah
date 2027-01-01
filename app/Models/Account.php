<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $guarded = ['id'];

    public const JENIS = ['Aset' => 'Aset', 'Kewajiban' => 'Kewajiban', 'Ekuitas' => 'Ekuitas', 'Pendapatan' => 'Pendapatan', 'Beban' => 'Beban'];

    public const KELOMPOK = [
        'Aset' => ['Kas & bank', 'Piutang', 'Persediaan', 'Aset lancar lain', 'Aset tetap'],
        'Kewajiban' => ['Hutang', 'Pinjaman'],
        'Ekuitas' => ['Modal', 'Laba'],
        'Pendapatan' => ['Pendapatan usaha', 'Pendapatan lain'],
        'Beban' => ['Harga pokok', 'Beban operasional', 'Beban lain'],
    ];

    protected function casts(): array
    {
        return ['is_cash' => 'boolean', 'for_in' => 'boolean', 'for_out' => 'boolean', 'is_contra' => 'boolean', 'is_active' => 'boolean'];
    }

    public function lines(): HasMany { return $this->hasMany(JournalLine::class); }

    public function scopeKas(Builder $q): Builder
    {
        return $q->where('is_cash', true)->where('is_active', true)->orderBy('sort')->orderBy('code');
    }

    /** Saldo normal di sisi debit? (Aset & Beban debit, kecuali akun kontra). */
    public function normalDebit(): bool
    {
        $debit = in_array($this->type, ['Aset', 'Beban'], true);

        return $this->is_contra ? ! $debit : $debit;
    }

    public function getLabelAttribute(): string
    {
        return $this->code.' · '.$this->name;
    }
}
