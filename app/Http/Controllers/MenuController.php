<?php

namespace App\Http\Controllers;

use App\Http\Requests\MenuRequest;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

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
        $data = $request->validated();
        $photoPath = $this->storePhoto($data);

        try {
            $menu = $this->menuService->createMenu($data);
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('menu.index')
            ->with('status', "Menu \"{$menu->nama_menu}\" berhasil ditambahkan.");
    }

    public function update(MenuRequest $request, int $idMenu): RedirectResponse
    {
        $data = $request->validated();
        $photoPath = $this->storePhoto($data);

        try {
            $menu = $this->menuService->updateMenu($idMenu, $data);
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('menu.index')
            ->with('status', "Menu \"{$menu->nama_menu}\" berhasil diperbarui.");
    }

    private function storePhoto(array &$data): ?string
    {
        $photo = $data['foto_menu'] ?? null;
        unset($data['foto_menu']);

        if (! $photo instanceof UploadedFile) {
            return null;
        }

        $temporaryPath = $photo->getPathname();

        if ($temporaryPath === '' || ! is_file($temporaryPath)) {
            throw ValidationException::withMessages([
                'foto_menu' => 'File foto tidak dapat dibaca. Silakan pilih ulang foto menu.',
            ]);
        }

        $contents = file_get_contents($temporaryPath);
        $extension = $photo->guessExtension();

        if ($contents === false || ! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'foto_menu' => 'File foto tidak dapat dibaca. Silakan pilih ulang foto menu.',
            ]);
        }

        $path = 'menu/'.Str::uuid().'.'.$extension;

        if (! Storage::disk('public')->put($path, $contents, 'public')) {
            throw new RuntimeException('Foto menu gagal disimpan.');
        }

        $data['foto_menu'] = $path;

        return $path;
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
