<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Aset tetap, disusutkan garis lurus per bulan mulai bulan setelah perolehan. */
class FixedAsset extends Model
{
    protected $guarded = ['id'];

    public const KATEGORI = [
        'Peralatan' => ['Peralatan', 48], 'Mesin' => ['Mesin', 96], 'Kendaraan' => ['Kendaraan', 96],
        'Elektronik & komputer' => ['Elektronik & komputer', 48], 'Bangunan & greenhouse' => ['Bangunan & greenhouse', 240], 'Lainnya' => ['Lainnya', 48],
    ];

    public const SUMBER = ['Kas' => 'Dibayar dari kas / bank', 'Hutang' => 'Belum dibayar (hutang)', 'Saldo awal' => 'Sudah dimiliki sebelum pembukuan dimulai'];

    protected function casts(): array
    {
        return ['acquired_on' => 'date', 'disposed_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(fn (FixedAsset $a) => $a->created_by ??= auth()->id());
    }

    public function cashAccount(): BelongsTo { return $this->belongsTo(Account::class, 'cash_account_id'); }
    public function disposalAccount(): BelongsTo { return $this->belongsTo(Account::class, 'disposal_account_id'); }

    public function susutBulanan(): float
    {
        return $this->life_months > 0 ? max(0, ((int) $this->cost - (int) $this->residual) / (int) $this->life_months) : 0;
    }

    /** Jumlah bulan penyusutan sampai akhir bulan $tanggal (inklusif). */
    public function bulanSusut(string $tanggal): int
    {
        $mulai = CarbonImmutable::parse($this->acquired_on)->startOfMonth()->addMonth();
        $akhir = CarbonImmutable::parse($tanggal)->startOfMonth();
        if ($this->disposed_on) {
            $akhir = min($akhir, CarbonImmutable::parse($this->disposed_on)->startOfMonth()->subMonth());
        }
        if ($akhir->lt($mulai)) {
            return 0;
        }

        return min((int) $this->life_months, (int) $mulai->diffInMonths($akhir) + 1);
    }

    /** Akumulasi penyusutan sampai akhir bulan $tanggal. */
    public function akumulasi(string $tanggal): int
    {
        $n = $this->bulanSusut($tanggal);

        return $n >= (int) $this->life_months ? max(0, (int) $this->cost - (int) $this->residual) : (int) round($n * $this->susutBulanan());
    }

    public function nilaiBuku(?string $tanggal = null): int
    {
        return (int) $this->cost - $this->akumulasi($tanggal ?? today()->toDateString());
    }
}
