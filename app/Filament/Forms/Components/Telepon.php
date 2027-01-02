<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

/**
 * Isian nomor HP/WA: saat diketik otomatis diberi tanda pisah agar mudah dibaca (0812-3456-7890, 62 812-3456-7890),
 * tetapi yang disimpan tetap angka saja (081234567890 / 6281234567890) agar tautan WhatsApp tetap bekerja.
 */
class Telepon extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->tel();
        $this->maxLength(30);
        $this->mask(RawJs::make(<<<'JS'
            $input.startsWith('+62') ? '+62 999-9999-99999'
                : ($input.startsWith('62') ? '62 999-9999-99999'
                : ($input.startsWith('08') ? '9999-9999-99999'
                : ($input.startsWith('0') ? '999-9999-99999' : '9999-9999-99999')))
        JS));
        $this->stripCharacters([' ', '-', '(', ')', '.']);
        $this->placeholder('0812-3456-7890');
        $this->rule('regex:/^\+?[0-9]{8,16}$/');
        $this->validationMessages(['regex' => 'Nomor telepon hanya berisi angka, 8–16 digit.']);
    }
}
