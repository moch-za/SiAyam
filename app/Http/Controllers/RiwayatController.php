<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelTransaksiRequest;
use App\Services\TransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function __construct(
        private readonly TransaksiService $transaksiService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only([
            'search',
            'status',
            'metode',
            'layanan',
            'tanggal_dari',
            'tanggal_sampai',
        ]);

        $transactions = $this->transaksiService->getHistory($filters);

        return view('riwayat.index', [
            'transactions' => $transactions,
            'filters' => $filters,
        ]);
    }

    public function cancel(CancelTransaksiRequest $request, int $idTransaksi): RedirectResponse
    {
        $transaksi = $this->transaksiService->cancelTransaksi(
            $idTransaksi,
            $request->validated('catatan_koreksi'),
        );

        return redirect()
            ->route('riwayat.index', $request->only(['search', 'status', 'metode', 'layanan', 'tanggal_dari', 'tanggal_sampai']))
            ->with('status', "Transaksi {$transaksi->no_transaksi} berhasil dibatalkan.");
    }
}
