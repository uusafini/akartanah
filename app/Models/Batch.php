<?php

namespace App\Models;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Batch extends Model
{
    protected $table = 'batches';

    protected $guarded = ['id'];

    public const STATUS = ['Menunggu uji' => 'Menunggu uji', 'Lolos' => 'Lolos', 'Ditahan' => 'Ditahan'];

    protected function casts(): array
    {
        return [
            'produced_at' => 'date',
            'packed_at' => 'date',
            'best_before' => 'date',
            'extra_tests' => 'array',
            'timeline' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Status Lolos melepas stok hasil produksi yang tertahan; status lain menahannya lagi.
        static::updated(function (Batch $b) {
            if ($b->wasChanged('status')) {
                Production::sesuaikanTahanan($b);
            }
        });
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function productions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Production::class); }

    /** Kode batch selalu huruf besar tanpa spasi. */
    public function setCodeAttribute(?string $v): void
    {
        $this->attributes['code'] = strtoupper(preg_replace('/\s+/', '', (string) $v));
    }

    /** @return list<array{uji:string,hasil:string,batas:string,metode:string}> */
    public function hasilUji(): array
    {
        return collect($this->extra_tests ?? [])->map(fn ($u) => array_is_list((array) $u)
            ? ['uji' => $u[0] ?? '', 'hasil' => $u[1] ?? '', 'batas' => $u[2] ?? '', 'metode' => $u[3] ?? '']
            : array_merge(['uji' => '', 'hasil' => '', 'batas' => '', 'metode' => ''], $u))
            ->filter(fn ($u) => filled($u['uji']))->values()->all();
    }

    /** @return list<array{tanggal:string,kegiatan:string}> */
    public function perjalanan(): array
    {
        return collect($this->timeline ?? [])->filter(fn ($x) => filled($x['kegiatan'] ?? null))->values()->all();
    }

    /** Alamat Kartu Mutu dari APP_URL, agar QR yang dicetak selalu menuju domain resmi. */
    public function urlPublik(): string
    {
        return rtrim((string) config('app.url'), '/').'/batch/'.rawurlencode($this->code);
    }

    /** QR berisi alamat Kartu Mutu batch ini, untuk dicetak di kemasan. */
    public function qrSvg(): string
    {
        return (new QRCode(new QROptions([
            'outputType' => 'svg',
            'outputBase64' => false,
            'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'svgAddXmlHeader' => false,
            'drawLightModules' => false,
        ])))->render($this->urlPublik());
    }
}
