<?php

namespace App\Filament\Forms\Components;

use App\Support\Rupiah as R;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

/**
 * Isian uang: tampil dengan titik ribuan saat diketik ("1.250.000"), disimpan sebagai angka.
 * Pakai ->desimal() untuk harga kecil yang boleh berkoma (mis. harga per gram "12,5").
 */
class Rupiah extends TextInput
{
    protected bool|Closure $bolehDesimal = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->numeric();
        $this->mask(fn (Rupiah $component) => RawJs::make($component->isDesimal() ? '$money($input, \',\', \'.\', 2)' : '$money($input, \',\', \'.\', 0)'));
        // isi lama (mis. "0") terpilih saat diklik, jadi angka yang diketik langsung menggantikannya
        $this->extraInputAttributes(['x-on:focus' => '$el.select()', 'class' => 'at-rupiah'], merge: true);
        $this->inputMode(fn (Rupiah $component) => $component->isDesimal() ? 'decimal' : 'numeric');
        $this->stateCast(fn (Rupiah $component) => new RupiahCast($component->isDesimal()));
        // aturan numeric/min/max dijalankan pada angka yang sudah dibersihkan dari titik ribuan
        $this->mutateStateForValidationUsing(function (mixed $state, Rupiah $component) {
            $n = R::parse($state, $component->isDesimal());

            return $n === false ? $state : $n;
        });
    }

    public function desimal(bool|Closure $condition = true): static
    {
        $this->bolehDesimal = $condition;

        return $this;
    }

    public function isDesimal(): bool
    {
        return (bool) $this->evaluate($this->bolehDesimal);
    }

    /** Lewati pengubah angka bawaan (yang akan membaca "39.000" sebagai 39); RupiahCast yang mengurus. */
    public function getDefaultStateCasts(): array
    {
        return [];
    }

    public function getType(): string
    {
        return 'text';
    }
}
