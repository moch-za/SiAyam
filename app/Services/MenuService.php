<?php

namespace App\Services;

use App\Models\Menu;
use App\Repositories\MenuRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class MenuService
{
    public function __construct(
        private readonly MenuRepository $menuRepository,
    ) {}

    public function getPosMenuData(?string $search = null, ?string $kategori = null): array
    {
        return [
            'menus' => $this->menuRepository->getActiveForPos($search, $kategori),
            'counts' => $this->menuRepository->getActiveCategoryCounts(),
        ];
    }

    public function getManagementMenus(?string $search = null, ?string $kategori = null, ?string $status = null): Collection
    {
        return $this->menuRepository->getAllForManagement($search, $kategori, $status);
    }

    public function createMenu(array $data): Menu
    {
        return $this->menuRepository->create([
            'nama_menu' => trim($data['nama_menu']),
            'kategori' => $data['kategori'],
            'harga' => (int) $data['harga'],
            'foto_menu' => $data['foto_menu'] ?? null,
            'punya_varian_sambal' => (bool) ($data['punya_varian_sambal'] ?? false),
            'status_aktif' => (bool) ($data['status_aktif'] ?? true),
        ]);
    }

    public function updateMenu(int $idMenu, array $data): Menu
    {
        $menu = $this->menuRepository->findById($idMenu);

        if (! $menu) {
            throw ValidationException::withMessages([
                'menu' => 'Data menu tidak ditemukan.',
            ]);
        }

        return $this->menuRepository->update($menu, [
            'nama_menu' => trim($data['nama_menu']),
            'kategori' => $data['kategori'],
            'harga' => (int) $data['harga'],
            'foto_menu' => $data['foto_menu'] ?? $menu->foto_menu,
            'punya_varian_sambal' => (bool) ($data['punya_varian_sambal'] ?? false),
            'status_aktif' => array_key_exists('status_aktif', $data)
                ? (bool) $data['status_aktif']
                : $menu->status_aktif,
        ]);
    }

    public function toggleStatus(int $idMenu): Menu
    {
        $menu = $this->menuRepository->findById($idMenu);

        if (! $menu) {
            throw ValidationException::withMessages([
                'menu' => 'Data menu tidak ditemukan.',
            ]);
        }

        return $this->menuRepository->update($menu, [
            'status_aktif' => ! $menu->status_aktif,
        ]);
    }
}
