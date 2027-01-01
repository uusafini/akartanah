<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Kartu Mutu digital: tanggal kemas, terbaik dipakai sebelum, perjalanan batch, penguji.
 * Hasil uji (extra_tests) diubah ke bentuk berkunci agar bisa diisi lewat dashboard.
 * Batch contoh dari prototipe dilengkapi tanggal dan perjalanannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $t) {
            $t->date('packed_at')->nullable()->after('produced_at');
            $t->date('best_before')->nullable()->after('packed_at');
            $t->json('timeline')->nullable()->after('extra_tests');
            $t->string('tested_by')->nullable()->after('timeline');
        });

        $bulan = ['januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6, 'juli' => 7,
            'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12];
        $tgl = function (?string $s) use ($bulan) {
            if (! $s || ! preg_match('/^(?:(\d{1,2})\s+)?([a-z]+)\s+(\d{4})$/i', trim($s), $m) || ! isset($bulan[strtolower($m[2])])) {
                return null;
            }

            return sprintf('%04d-%02d-%02d', $m[3], $bulan[strtolower($m[2])], $m[1] ?: 1);
        };

        $proto = collect(File::exists($f = database_path('seeders/data/batches.json')) ? json_decode(File::get($f), true) : [])->keyBy('code');

        foreach (DB::table('batches')->get() as $b) {
            $uji = collect(json_decode((string) $b->extra_tests, true) ?: [])->map(fn ($u) => array_is_list((array) $u)
                ? ['uji' => $u[0] ?? '', 'hasil' => $u[1] ?? '', 'batas' => $u[2] ?? '', 'metode' => $u[3] ?? '']
                : $u)->values()->all();
            $isi = ['extra_tests' => json_encode($uji, JSON_UNESCAPED_UNICODE)];

            if ($p = $proto->get($b->code)) {
                $isi += [
                    'produced_at' => $b->produced_at ?: $tgl($p['prodDate'] ?? null),
                    'packed_at' => $tgl($p['packDate'] ?? null),
                    'best_before' => $tgl($p['best'] ?? null),
                    'timeline' => json_encode(collect($p['tl'] ?? [])->map(fn ($x) => ['tanggal' => $x[0], 'kegiatan' => $x[1]])->all(), JSON_UNESCAPED_UNICODE),
                    'tested_by' => 'Tim Mutu Cisaga',
                ];
                if (str_contains((string) $b->notes, 'produksi; kemas')) {
                    $isi['notes'] = null;
                }
            }
            DB::table('batches')->where('id', $b->id)->update($isi);
        }
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $t) {
            $t->dropColumn(['packed_at', 'best_before', 'timeline', 'tested_by']);
        });
    }
};
