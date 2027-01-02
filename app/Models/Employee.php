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

    public const SIM = ['A' => 'SIM A', 'A Umum' => 'SIM A Umum', 'B I' => 'SIM B I', 'B I Umum' => 'SIM B I Umum', 'B II' => 'SIM B II',
        'B II Umum' => 'SIM B II Umum', 'C' => 'SIM C', 'C I' => 'SIM C I', 'C II' => 'SIM C II', 'D' => 'SIM D', 'D I' => 'SIM D I', 'Internasional' => 'SIM Internasional'];

    public const JENJANG = ['SD' => 'SD / sederajat', 'SMP' => 'SMP / sederajat', 'SMA' => 'SMA', 'SMK' => 'SMK', 'D1' => 'D1', 'D2' => 'D2', 'D3' => 'D3',
        'D4' => 'D4 / Sarjana terapan', 'S1' => 'S1', 'S2' => 'S2', 'S3' => 'S3', 'Pesantren' => 'Pesantren', 'Kursus' => 'Kursus / pelatihan'];

    public const PTKP = ['TK/0' => 'TK/0', 'TK/1' => 'TK/1', 'TK/2' => 'TK/2', 'TK/3' => 'TK/3', 'K/0' => 'K/0', 'K/1' => 'K/1', 'K/2' => 'K/2', 'K/3' => 'K/3'];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted', 'npwp' => 'encrypted', 'bank_account' => 'encrypted',
            'birth_date' => 'date', 'join_date' => 'date', 'contract_end' => 'date', 'exit_date' => 'date',
            'bpjs_kes' => 'boolean', 'bpjs_tk' => 'boolean', 'documents' => 'array', 'licenses' => 'array', 'educations' => 'array', 'experiences' => 'array',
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

    public function employeeSkills()
    {
        return $this->hasMany(EmployeeSkill::class)->orderBy('sort');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'employee_skills')->withPivot('level', 'note');
    }

    /** Pendidikan formal tertinggi (kursus/pesantren tidak dihitung). */
    public function pendidikanTerakhir(): ?string
    {
        $urut = array_flip(['SD', 'SMP', 'SMA', 'SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3']);
        $baris = collect($this->educations ?? [])->filter(fn ($e) => isset($urut[$e['jenjang'] ?? '']))
            ->sortByDesc(fn ($e) => $urut[$e['jenjang']] === 3 ? 2.5 : $urut[$e['jenjang']])->first();

        return $baris ? trim($baris['jenjang'].' '.($baris['jurusan'] ?? '')) : null;
    }

    /** SIM yang habis atau habis dalam 30 hari. @return list<string> */
    public function simHampirHabis(): array
    {
        return collect($this->licenses ?? [])->filter(fn ($l) => ! empty($l['berlaku']) && \Illuminate\Support\Carbon::parse($l['berlaku'])->lte(now()->addDays(30)))
            ->map(fn ($l) => 'SIM '.$l['jenis'])->values()->all();
    }

    /** Isian yang pernah diketik karyawan lain, untuk saran otomatis. @return list<string> */
    public static function saran(string $kolom, string $kunci): array
    {
        return static::query()->whereNotNull($kolom)->pluck($kolom)->flatMap(fn ($baris) => collect(is_array($baris) ? $baris : json_decode((string) $baris, true) ?? [])->pluck($kunci))
            ->filter()->map(fn ($v) => trim($v))->unique()->sort()->values()->all();
    }
}
