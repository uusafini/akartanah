<?php

namespace App\Http\Controllers;

use App\Models\Production;

/** Lembar kerja produksi: kebutuhan bahan, langkah kerja dengan kotak centang, standar hasil, dan kolom paraf. */
class LembarKerjaController extends Controller
{
    public function __invoke(Production $production)
    {
        if (! auth()->check()) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }
        abort_unless(auth()->user()->can('produksi.lihat'), 403);
        $production->load(['recipe', 'item', 'batch', 'warehouse', 'components.item']);

        return view('filament.cetak.lembar-kerja', ['p' => $production, 'r' => $production->recipe]);
    }
}
