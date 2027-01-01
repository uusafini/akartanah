<?php

namespace App\Exceptions;

use RuntimeException;

class StokKurang extends RuntimeException
{
    public function __construct(public string $barang, public float $ada, public float $diminta, public string $satuan = '')
    {
        $f = fn ($n) => rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
        parent::__construct("Stok {$barang} tidak cukup: ada {$f($ada)} {$satuan}, dibutuhkan {$f($diminta)} {$satuan}.");
    }
}
