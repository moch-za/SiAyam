<?php

namespace App\Repositories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

class MenuRepository
{
    public function findById(int $idMenu): ?Menu
    {
        return Menu::find($idMenu);
    }

    public function getActiveForPos(?string $search = null, ?string $kategori = null): Collection
    {
        $query = Menu::where('status_aktif', true);

        if ($kategori && $kategori !== 'Semua') {
            $query->where('kategori', $kategori);
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where('nama_menu', 'like', $term);
        }

        return $query
            ->orderByRaw("CASE kategori WHEN 'Paket Ayam' THEN 1 WHEN 'Tambahan' THEN 2 WHEN 'Minuman' THEN 3 ELSE 4 END")
            ->orderBy('id_menu')
            ->get();
    }

    public function getActiveCategoryCounts(): array
    {
        $counts = Menu::where('status_aktif', true)
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori')
            ->all();

        return [
            'Semua' => array_sum($counts),
            'Paket Ayam' => (int) ($counts['Paket Ayam'] ?? 0),
            'Tambahan' => (int) ($counts['Tambahan'] ?? 0),
            'Minuman' => (int) ($counts['Minuman'] ?? 0),
        ];
    }

    public function getAllForManagement(?string $search = null, ?string $kategori = null, ?string $status = null): Collection
    {
        $query = Menu::query();

        if ($kategori && $kategori !== 'Semua') {
            $query->where('kategori', $kategori);
        }

        if ($status === 'aktif') {
            $query->where('status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('status_aktif', false);
        }

        if ($search !== null && trim($search) !== '') {
            $query->where('nama_menu', 'like', '%'.trim($search).'%');
        }

        return $query
            ->orderByDesc('status_aktif')
            ->orderByRaw("CASE kategori WHEN 'Paket Ayam' THEN 1 WHEN 'Tambahan' THEN 2 WHEN 'Minuman' THEN 3 ELSE 4 END")
            ->orderBy('nama_menu')
            ->get();
    }

    public function findManyActiveByIds(array $ids): Collection
    {
        return Menu::whereIn('id_menu', $ids)
            ->where('status_aktif', true)
            ->get()
            ->keyBy('id_menu');
    }

    public function create(array $data): Menu
    {
        return Menu::create($data);
    }

    public function update(Menu $menu, array $data): Menu
    {
        $menu->update($data);

        return $menu->refresh();
    }
}
