<?php

namespace App\Filament\Forms\Components;

use App\Support\Rupiah as R;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

/** State isian Rupiah: di layar "39.000", saat dibaca/disimpan menjadi angka 39000. */
class RupiahCast implements StateCast
{
    public function __construct(protected bool $desimal = false) {}

    public function get(mixed $state): int|float|string|null
    {
        $n = R::parse($state, $this->desimal);

        // teks tidak sah dibiarkan apa adanya agar aturan validasi yang menolaknya
        return $n === false ? $state : $n;
    }

    public function set(mixed $state): mixed
    {
        return R::format($state, $this->desimal) ?? $state;
    }
}
