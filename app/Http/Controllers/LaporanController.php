<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
    ) {}

    public function daily(Request $request): View
    {
        $tanggal = $request->input('tanggal', now()->format('Y-m-d'));
        $report = $this->laporanService->getDailyReport($tanggal);

        return view('laporan.index', [
            'report' => $report,
        ]);
    }

    public function monthly(Request $request): View
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2099, $tahun));

        $report = $this->laporanService->getMonthlyReport($bulan, $tahun);

        return view('laporan.index', [
            'report' => $report,
        ]);
    }
}
