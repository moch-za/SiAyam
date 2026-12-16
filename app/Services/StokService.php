<?php

namespace App\Services;

use App\Models\StokPeriodik;
use App\Models\User;
use App\Repositories\StokRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class StokService
{
    public function __construct(
        private readonly StokRepository $stokRepository,
    ) {}

    public function getPaginatedHistory(array $filters): LengthAwarePaginator
    {
        return $this->stokRepository->paginate($filters);
    }

    public function recordStok(User $user, array $data): StokPeriodik
    {
        return $this->stokRepository->create([
            'id_user' => $user->id_user,
            'tanggal_catat' => $data['tanggal_catat'],
            'nama_bahan' => trim($data['nama_bahan']),
            'jumlah_stok' => $data['jumlah_stok'],
            'satuan' => trim($data['satuan']),
            'jenis_aktivitas' => $data['jenis_aktivitas'],
            'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                ? trim((string) $data['keterangan'])
                : null,
        ]);
    }
}
