<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Hasil kerja (portofolio) di halaman Layanan.
 * Kutipan klien hanya tampil bila sudah ada izin tayang.
 * Data contoh dari prototipe tidak pernah tampil di situs produksi.
 */
class Project extends Model
{
    protected $guarded = ['id'];

    public const STATUS = ['Tampil' => 'Tampil', 'Sembunyi' => 'Sembunyi'];

    protected static function booted(): void
    {
        $hapus = fn () => \Illuminate\Support\Facades\Cache::forget('situs:proyek');
        static::saved($hapus);
        static::deleted($hapus);
    }

    protected function casts(): array
    {
        return [
            'consent' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function scopeTampil(Builder $q): Builder
    {
        $q->where('status', 'Tampil');
        if (app()->isProduction()) {
            $q->where('is_sample', false);
        }

        return $q->orderBy('sort')->orderBy('id');
    }

    /** Lokasi · durasi, seperti di kartu. */
    public function keterangan(): string
    {
        return collect([$this->location, $this->duration])->filter()->implode(' · ');
    }

    public function kutipanBolehTampil(): bool
    {
        return filled($this->quote) && ($this->consent || ($this->is_sample && ! app()->isProduction()));
    }

    /** Data ringkas untuk modal (aman di-cache). */
    public function keModal(): array
    {
        $kutip = $this->kutipanBolehTampil();

        return [
            'img' => \App\Support\Situs::gambar($this->image),
            'tag' => $this->tag,
            't' => $this->title,
            'm' => $this->keterangan(),
            'q' => $kutip ? $this->quote : null,
            'c' => $kutip ? $this->client : null,
        ];
    }
}
