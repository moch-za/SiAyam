<?php

namespace App\Repositories;

use App\Models\StokPeriodik;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StokRepository
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = StokPeriodik::with('user');

        if (! empty($filters['search'])) {
            $term = '%'.trim($filters['search']).'%';
            $query->where(function ($q) use ($term) {
                $q->where('nama_bahan', 'like', $term)
                    ->orWhere('keterangan', 'like', $term);
            });
        }

        if (! empty($filters['jenis_aktivitas']) && in_array($filters['jenis_aktivitas'], [StokPeriodik::AKTIVITAS_PEMBELIAN, StokPeriodik::AKTIVITAS_STOCK_OPNAME], true)) {
            $query->where('jenis_aktivitas', $filters['jenis_aktivitas']);
        }

        if (! empty($filters['tanggal'])) {
            $query->whereDate('tanggal_catat', $filters['tanggal']);
        }

        return $query->orderByDesc('tanggal_catat')
            ->orderByDesc('id_stok')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): StokPeriodik
    {
        return StokPeriodik::create($data);
    }
}
