<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Standar tunjangan satu tahun. Yang berlaku = tahun terakhir yang tanggal mulainya sudah lewat. */
class WageStandard extends Model
{
    protected $guarded = ['id'];

    public const BASIS = ['bulan' => 'Per bulan', 'hari' => 'Per hari hadir'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'daily_workers' => 'boolean'];
    }

    public function rows(): HasMany
    {
        return $this->hasMany(WageStandardRow::class)->orderBy('sort');
    }

    public static function berlaku($tanggal = null): ?self
    {
        return static::query()->with('rows')->whereDate('effective_from', '<=', \Illuminate\Support\Carbon::parse($tanggal ?? now()))
            ->orderByDesc('effective_from')->first();
    }

    /** Nominal loyalitas untuk masa kerja sekian tahun penuh. Mulai tahun ke-2 = setelah genap 1 tahun. */
    public function loyalitas(int $tahunPenuh): int
    {
        $kali = ($tahunPenuh + 1) - $this->loyalty_start_year + 1;
        if ($kali <= 0 || ! $this->loyalty_amount) {
            return 0;
        }
        $n = $kali * (int) $this->loyalty_amount;

        return $this->loyalty_max ? min($n, (int) $this->loyalty_max) : $n;
    }

    /** Target baris untuk Select: jenjang lalu jabatan tertentu. */
    public static function pilihanTarget(): array
    {
        return [
            'Jenjang' => Position::JENJANG,
            'Jabatan tertentu (menggantikan angka jenjangnya)' => Position::query()->orderBy('level')->orderBy('sort')->get()
                ->mapWithKeys(fn (Position $p) => ['P:'.$p->id => $p->name.' ('.$p->level.($p->scope === 'cabang' ? ', cabang' : '').')'])->all(),
        ];
    }
}
