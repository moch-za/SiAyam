<?php

namespace App\Services;

use App\Repositories\TransaksiRepository;
use Carbon\Carbon;

class LaporanService
{
    public function __construct(
        private readonly TransaksiRepository $transaksiRepository,
    ) {}

    public function getDailyReport(string $tanggal): array
    {
        $date = Carbon::parse($tanggal);
        $start = $date->copy()->startOfDay()->format('Y-m-d H:i:s');
        $end = $date->copy()->endOfDay()->format('Y-m-d H:i:s');

        return $this->buildReportPayload($start, $end, [
            'mode' => 'harian',
            'tanggal' => $date->format('Y-m-d'),
            'label_periode' => $date->translatedFormat('d F Y'),
        ]);
    }

    public function getMonthlyReport(int $bulan, int $tahun): array
    {
        $date = Carbon::createFromDate($tahun, $bulan, 1);
        $start = $date->copy()->startOfMonth()->format('Y-m-d H:i:s');
        $end = $date->copy()->endOfMonth()->format('Y-m-d H:i:s');

        return $this->buildReportPayload($start, $end, [
            'mode' => 'bulanan',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'label_periode' => $date->translatedFormat('F Y'),
        ]);
    }

    private function buildReportPayload(string $start, string $end, array $meta): array
    {
        $summary = $this->transaksiRepository->getClosingSummaryByDateRange($start, $end);
        $totalSelesai = max(0, $summary['jumlah_selesai']);

        $cashPct = $totalSelesai > 0
            ? (int) round(($summary['jumlah_cash'] / $totalSelesai) * 100)
            : 0;

        $qrisPct = $totalSelesai > 0
            ? 100 - $cashPct
            : 0;

        if ($totalSelesai > 0 && $summary['jumlah_qris'] === 0) {
            $qrisPct = 0;
        }

        $summary['cash_pct'] = $cashPct;
        $summary['qris_pct'] = $qrisPct;

        $menuRecap = $this->transaksiRepository->getMenuRecapByDateRange($start, $end);
        $transactions = $this->transaksiRepository->getTransactionsByDateRange($start, $end);

        return [
            ...$meta,
            'summary' => $summary,
            'menu_recap' => $menuRecap,
            'transactions' => $transactions,
        ];
    }
}
