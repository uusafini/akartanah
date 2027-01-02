<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/** Catatan aktivitas. Tidak bisa diubah atau dihapus lewat aplikasi; dibersihkan otomatis setelah 1 tahun. */
class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public const AKSI = [
        'buat' => 'Buat', 'ubah' => 'Ubah', 'hapus' => 'Hapus', 'aksi' => 'Aksi penting',
        'login' => 'Login', 'logout' => 'Logout', 'login_gagal' => 'Login gagal',
    ];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log aktivitas tidak bisa diubah.'));
        static::deleting(fn () => throw new LogicException('Log aktivitas tidak bisa dihapus.'));
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function subject(): MorphTo { return $this->morphTo(); }

    /** Masa simpan 1 tahun (MassPrunable menghapus langsung lewat query, tanpa event). */
    public function prunable()
    {
        return static::query()->where('created_at', '<', now()->subYear());
    }
}
