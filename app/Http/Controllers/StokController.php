<?php

namespace App\Http\Controllers;

use App\Http\Requests\StokRequest;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StokController extends Controller
{
    public function __construct(
        private readonly StokService $stokService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'jenis_aktivitas', 'tanggal']);
        $records = $this->stokService->getPaginatedHistory($filters);

        return view('stok.index', [
            'records' => $records,
            'filters' => $filters,
        ]);
    }

    public function store(StokRequest $request): RedirectResponse
    {
        $stok = $this->stokService->recordStok(
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route('stok.index')
            ->with('status', "Catatan stok \"{$stok->nama_bahan}\" berhasil disimpan.");
    }
}
