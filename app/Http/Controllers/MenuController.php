<?php

namespace App\Http\Controllers;

use App\Http\Requests\MenuRequest;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(
        private readonly MenuService $menuService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $kategori = $request->string('kategori', 'Semua')->toString();
        $status = $request->string('status', 'semua')->toString();

        $menus = $this->menuService->getManagementMenus($search, $kategori, $status);

        return view('menu.index', [
            'menus' => $menus,
            'kategoriList' => Menu::KATEGORI_LIST,
            'filters' => [
                'search' => $search,
                'kategori' => $kategori,
                'status' => $status,
            ],
        ]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $menu = $this->menuService->createMenu($request->validated());

        return redirect()
            ->route('menu.index')
            ->with('status', "Menu \"{$menu->nama_menu}\" berhasil ditambahkan.");
    }

    public function update(MenuRequest $request, int $idMenu): RedirectResponse
    {
        $menu = $this->menuService->updateMenu($idMenu, $request->validated());

        return redirect()
            ->route('menu.index')
            ->with('status', "Menu \"{$menu->nama_menu}\" berhasil diperbarui.");
    }

    public function toggleStatus(int $idMenu): RedirectResponse
    {
        $menu = $this->menuService->toggleStatus($idMenu);
        $label = $menu->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('menu.index')
            ->with('status', "Menu \"{$menu->nama_menu}\" berhasil {$label}.");
    }
}
