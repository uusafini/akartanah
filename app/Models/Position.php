<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jabatan dengan jenjang J1–J5, atasan, dan lingkup (pusat / tiap cabang). Satu orang boleh merangkap beberapa jabatan. */
class Position extends Model
{
    protected $guarded = ['id'];

    public const JENJANG = ['J1' => 'J1 · Pimpinan', 'J2' => 'J2 · Kepala', 'J3' => 'J3 · Koordinator', 'J4' => 'J4 · Staf', 'J5' => 'J5 · Pelaksana'];

    public const LINGKUP = ['pusat' => 'Kantor pusat', 'cabang' => 'Tiap cabang'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function division(): BelongsTo { return $this->belongsTo(Division::class); }
    public function parent(): BelongsTo { return $this->belongsTo(Position::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(Position::class, 'parent_id')->orderBy('sort'); }
    /** Pemegang jabatan utama. */
    public function employees(): HasMany { return $this->hasMany(Employee::class); }
    /** Pemegang rangkap. */
    public function concurrentEmployees(): BelongsToMany { return $this->belongsToMany(Employee::class, 'employee_position'); }

    /** Semua pemegang (utama + rangkap) yang aktif, opsional per cabang. */
    public function pemegang(?int $cabang = null): \Illuminate\Support\Collection
    {
        $q = fn ($r) => $r->where('status', 'Aktif')->when($cabang, fn ($x) => $x->where('branch_id', $cabang));

        return $q($this->employees())->get()->toBase()->map(fn ($e) => ['orang' => $e, 'rangkap' => false])
            ->merge($q($this->concurrentEmployees())->get()->toBase()->map(fn ($e) => ['orang' => $e, 'rangkap' => true]))
            ->unique(fn ($x) => $x['orang']->id)->values();
    }
}
