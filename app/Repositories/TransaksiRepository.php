<?php

namespace App\Repositories;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TransaksiRepository
{
    public function findWithDetailsById(int $idTransaksi): ?Transaksi
    {
        return Transaksi::with(['user', 'details.menu'])->find($idTransaksi);
    }

    public function getLatestNoTransaksiByPrefix(string $prefix): ?string
    {
        return Transaksi::where('no_transaksi', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('no_transaksi')
            ->value('no_transaksi');
    }

    public function createTransaksi(array $data): Transaksi
    {
        return Transaksi::create($data);
    }

    public function createDetail(array $data): DetailTransaksi
    {
        return DetailTransaksi::create($data);
    }

    public function update(Transaksi $transaksi, array $data): Transaksi
    {
        $transaksi->update($data);

        return $transaksi->refresh();
    }

    public function paginateHistory(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Transaksi::with(['user', 'details.menu']);

        if (! empty($filters['search'])) {
            $term = '%'.trim($filters['search']).'%';
            $query->where(function ($q) use ($term) {
                $q->where('no_transaksi', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('nama_lengkap', 'like', $term))
                    ->orWhereHas('details.menu', fn ($m) => $m->where('nama_menu', 'like', $term));
            });
        }

        if (! empty($filters['status']) && in_array($filters['status'], [Transaksi::STATUS_SELESAI, Transaksi::STATUS_DIBATALKAN], true)) {
            $query->where('status_transaksi', $filters['status']);
        }

        if (! empty($filters['metode']) && in_array($filters['metode'], [Transaksi::METODE_CASH, Transaksi::METODE_QRIS], true)) {
            $query->where('metode_bayar', $filters['metode']);
        }

        if (! empty($filters['layanan']) && in_array($filters['layanan'], [Transaksi::LAYANAN_DINE_IN, Transaksi::LAYANAN_TAKEAWAY], true)) {
            $query->where('jenis_layanan', $filters['layanan']);
        }

        if (! empty($filters['tanggal_dari'])) {
            $query->whereDate('waktu_transaksi', '>=', $filters['tanggal_dari']);
        }

        if (! empty($filters['tanggal_sampai'])) {
            $query->whereDate('waktu_transaksi', '<=', $filters['tanggal_sampai']);
        }

        return $query->orderByDesc('waktu_transaksi')
            ->orderByDesc('id_transaksi')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getClosingSummaryByDateRange(string $startDateTime, string $endDateTime): array
    {
        $stats = Transaksi::whereBetween('waktu_transaksi', [$startDateTime, $endDateTime])
            ->selectRaw("
                SUM(CASE WHEN status_transaksi = 'selesai' THEN total_bayar ELSE 0 END) as total_omzet,
                SUM(CASE WHEN status_transaksi = 'selesai' THEN 1 ELSE 0 END) as jumlah_selesai,
                SUM(CASE WHEN status_transaksi = 'dibatalkan' THEN 1 ELSE 0 END) as jumlah_batal,
                SUM(CASE WHEN status_transaksi = 'selesai' AND metode_bayar = 'cash' THEN total_bayar ELSE 0 END) as total_cash,
                SUM(CASE WHEN status_transaksi = 'selesai' AND metode_bayar = 'cash' THEN 1 ELSE 0 END) as jumlah_cash,
                SUM(CASE WHEN status_transaksi = 'selesai' AND metode_bayar = 'qris' THEN total_bayar ELSE 0 END) as total_qris,
                SUM(CASE WHEN status_transaksi = 'selesai' AND metode_bayar = 'qris' THEN 1 ELSE 0 END) as jumlah_qris
            ")
            ->first();

        return [
            'total_omzet' => (int) ($stats->total_omzet ?? 0),
            'jumlah_selesai' => (int) ($stats->jumlah_selesai ?? 0),
            'jumlah_batal' => (int) ($stats->jumlah_batal ?? 0),
            'total_cash' => (int) ($stats->total_cash ?? 0),
            'jumlah_cash' => (int) ($stats->jumlah_cash ?? 0),
            'total_qris' => (int) ($stats->total_qris ?? 0),
            'jumlah_qris' => (int) ($stats->jumlah_qris ?? 0),
        ];
    }

    public function getMenuRecapByDateRange(string $startDateTime, string $endDateTime): Collection
    {
        return DetailTransaksi::query()
            ->join('tb_transaksi', 'tb_detail_transaksi.id_transaksi', '=', 'tb_transaksi.id_transaksi')
            ->join('tb_menu', 'tb_detail_transaksi.id_menu', '=', 'tb_menu.id_menu')
            ->where('tb_transaksi.status_transaksi', Transaksi::STATUS_SELESAI)
            ->whereBetween('tb_transaksi.waktu_transaksi', [$startDateTime, $endDateTime])
            ->groupBy('tb_menu.id_menu', 'tb_menu.nama_menu', 'tb_menu.kategori', 'tb_detail_transaksi.harga_satuan')
            ->select([
                'tb_menu.id_menu',
                'tb_menu.nama_menu',
                'tb_menu.kategori',
                'tb_detail_transaksi.harga_satuan',
                DB::raw('SUM(tb_detail_transaksi.jumlah) as total_terjual'),
                DB::raw('SUM(tb_detail_transaksi.subtotal) as subtotal_omzet'),
            ])
            ->orderByDesc('subtotal_omzet')
            ->orderBy('tb_menu.nama_menu')
            ->get();
    }

    public function getTransactionsByDateRange(string $startDateTime, string $endDateTime): Collection
    {
        return Transaksi::with(['user'])
            ->whereBetween('waktu_transaksi', [$startDateTime, $endDateTime])
            ->orderByDesc('waktu_transaksi')
            ->get();
    }
}
