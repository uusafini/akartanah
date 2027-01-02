<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\WageStandard;

/**
 * Rincian upah bulanan karyawan:
 * gaji pokok & tunjangan khusus (per karyawan) + makan, transport, komunikasi, jabatan, operasional (dari standar tunjangan tahun berjalan,
 * menurut jabatan utama: baris jabatan tertentu dulu, kalau tidak ada pakai baris jenjangnya) + loyalitas (otomatis dari masa kerja).
 */
class Upah
{
    public const KOMPONEN = [
        'base' => 'Gaji pokok', 'meal' => 'Tunjangan makan', 'transport' => 'Tunjangan transportasi', 'communication' => 'Tunjangan komunikasi',
        'position_pay' => 'Tunjangan jabatan', 'operational' => 'Tunjangan operasional', 'special' => 'Tunjangan khusus', 'loyalty' => 'Loyalitas',
    ];

    /** @return array{standar: ?WageStandard, baris: list<array{kode:string,nama:string,nilai:int,ket:?string}>, total:int, catatan:?string} */
    public static function rincian(Employee $e, $tanggal = null): array
    {
        $std = WageStandard::berlaku($tanggal);
        $pos = $e->position;
        $row = null;
        $harian = in_array($e->work_type, ['Harian', 'Borongan'], true);
        $ikutStandar = $std && (! $harian || $std->daily_workers);
        if ($ikutStandar && $pos) {
            $row = $std->rows->firstWhere('target', 'P:'.$pos->id) ?? $std->rows->firstWhere('target', $pos->level);
        }
        $sumber = $row ? (str_starts_with($row->target, 'P:') ? 'jabatan '.$pos->name : 'jenjang '.$row->target) : null;

        $baris = [['kode' => 'base', 'nama' => self::KOMPONEN['base'], 'nilai' => (int) $e->base_salary, 'ket' => $harian && $e->daily_wage ? 'Upah harian Rp '.number_format($e->daily_wage, 0, ',', '.') : null]];
        foreach (['meal', 'transport', 'communication', 'position_pay', 'operational'] as $k) {
            $nilai = (int) ($row?->{$k} ?? 0);
            $ket = $sumber;
            $basis = $k === 'meal' ? $std?->meal_basis : ($k === 'transport' ? $std?->transport_basis : 'bulan');
            if ($row && $basis === 'hari') {
                $ket = 'Rp '.number_format($nilai, 0, ',', '.').' × '.$std->work_days.' hari (perkiraan; nanti mengikuti absensi)';
                $nilai *= (int) $std->work_days;
            }
            $baris[] = ['kode' => $k, 'nama' => self::KOMPONEN[$k], 'nilai' => $nilai, 'ket' => $ket];
        }
        $baris[] = ['kode' => 'special', 'nama' => self::KOMPONEN['special'], 'nilai' => (int) $e->allowance, 'ket' => $e->allowance_note];

        $tahun = $e->join_date ? (int) floor($e->join_date->diffInYears(\Illuminate\Support\Carbon::parse($tanggal ?? now()))) : null;
        $loy = ($std && $tahun !== null) ? $std->loyalitas(max(0, $tahun)) : 0;
        $ketLoy = $tahun === null ? 'Isi tanggal masuk dulu' : 'Masa kerja '.$tahun.' tahun'.($loy ? '' : ' · mulai tahun ke-'.($std?->loyalty_start_year ?? 2));
        $baris[] = ['kode' => 'loyalty', 'nama' => self::KOMPONEN['loyalty'], 'nilai' => $loy, 'ket' => $ketLoy];

        $catatan = match (true) {
            ! $std => 'Belum ada standar tunjangan yang berlaku. Buat di SDM › Standar tunjangan.',
            $harian && ! $std->daily_workers => 'Karyawan '.mb_strtolower($e->work_type).': tunjangan standar tidak berlaku (bisa diubah di standar tunjangan).',
            ! $pos => 'Pilih jabatan utama agar tunjangan standar terisi.',
            ! $row => 'Standar '.$std->year.' belum punya baris untuk jenjang '.$pos->level.'.',
            default => null,
        };

        return ['standar' => $std, 'baris' => $baris, 'total' => array_sum(array_column($baris, 'nilai')), 'catatan' => $catatan];
    }
}
