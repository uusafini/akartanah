<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Karyawan: jabatan utama + rangkap, cabang penempatan, jenis kerja, data pajak/BPJS. NIK, NPWP, dan rekening disimpan terenkripsi. */
class Employee extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public const JENIS_KERJA = ['Bulanan' => 'Bulanan', 'Harian' => 'Harian', 'Borongan' => 'Borongan'];

    public const KONTRAK = ['Tetap' => 'Tetap', 'PKWT' => 'Kontrak (PKWT)', 'Harian lepas' => 'Harian lepas', 'Borongan' => 'Borongan'];

    public const PTKP = ['TK/0' => 'TK/0', 'TK/1' => 'TK/1', 'TK/2' => 'TK/2', 'TK/3' => 'TK/3', 'K/0' => 'K/0', 'K/1' => 'K/1', 'K/2' => 'K/2', 'K/3' => 'K/3'];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted', 'npwp' => 'encrypted', 'bank_account' => 'encrypted',
            'birth_date' => 'date', 'join_date' => 'date', 'contract_end' => 'date', 'exit_date' => 'date',
            'bpjs_kes' => 'boolean', 'bpjs_tk' => 'boolean', 'documents' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $e) {
            if (! $e->code) {
                $akhir = static::withTrashed()->where('code', 'like', 'KRY-%')->orderByDesc('code')->value('code');
                $e->code = 'KRY-'.str_pad((string) ((int) substr((string) $akhir, 4) + 1), 3, '0', STR_PAD_LEFT);
            }
            $e->branch_id ??= Branch::pusatId();
        });
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function position(): BelongsTo { return $this->belongsTo(Position::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function rangkap(): BelongsToMany { return $this->belongsToMany(Position::class, 'employee_position'); }

    /** Atasan langsung: pemegang jabatan atasan (di cabang yang sama bila jabatan itu bertingkat cabang). */
    public function atasan(): ?Employee
    {
        $atas = $this->position?->parent;
        if (! $atas) {
            return null;
        }
        $cabang = $atas->scope === 'cabang' ? $this->branch_id : null;

        return $atas->pemegang($cabang)->first()['orang'] ?? null;
    }

    /** Tampilkan 4 digit terakhir saja, mis. ••••1234. */
    public static function samarkan(?string $nilai): ?string
    {
        return $nilai ? '••••'.mb_substr(preg_replace('/\s+/', '', $nilai), -4) : null;
    }

    public function masaKerja(): ?string
    {
        if (! $this->join_date) {
            return null;
        }
        $d = $this->join_date->diff($this->exit_date ?? now());

        return trim(($d->y ? $d->y.' th ' : '').$d->m.' bln');
    }
}
