<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Keahlian (kamus bersama). Nama dirapikan agar "landscape" dan "Landscape" tidak jadi dua. */
class Skill extends Model
{
    protected $guarded = ['id'];

    public const LEVEL = ['Belajar' => 'Sedang belajar', 'Bisa' => 'Bisa', 'Mahir' => 'Mahir', 'Ahli' => 'Ahli / bisa mengajari'];

    protected static function booted(): void
    {
        static::saving(fn (Skill $s) => $s->name = ucfirst(trim(preg_replace('/\s+/', ' ', (string) $s->name))));
    }

    /** Cari yang sama (tanpa peduli huruf besar/kecil) sebelum membuat baru. */
    public static function ambilAtauBuat(string $nama): self
    {
        $nama = ucfirst(trim(preg_replace('/\s+/', ' ', $nama)));

        return static::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($nama)])->first() ?? static::create(['name' => $nama]);
    }

    public function employeeSkills()
    {
        return $this->hasMany(EmployeeSkill::class);
    }
}
