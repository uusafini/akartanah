<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Menampilkan file bukti uang masuk/keluar (disimpan privat). */
class BuktiKasController extends Controller
{
    public function __invoke(Request $request, CashTransaction $transaksi)
    {
        if (! auth()->check()) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }
        abort_unless(auth()->user()->can('keuangan.lihat'), 403);
        $file = array_values((array) $transaksi->proofs)[(int) $request->query('i', 0)] ?? null;
        abort_unless($file && Storage::disk('local')->exists($file), 404);

        return Storage::disk('local')->response($file);
    }
}
