<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Services\MenuService;
use App\Services\TransaksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function __construct(
        private readonly MenuService $menuService,
        private readonly TransaksiService $transaksiService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $kategori = $request->string('kategori', 'Semua')->toString();

        $menuData = $this->menuService->getPosMenuData($search, $kategori);
        $cart = $this->transaksiService->getCartState();

        return view('kasir.index', [
            'menus' => $menuData['menus'],
            'counts' => $menuData['counts'],
            'cart' => $cart,
            'search' => $search,
            'activeKategori' => $kategori,
        ]);
    }

    public function addToCart(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'id_menu' => ['required', 'integer'],
            'varian_sambal' => ['nullable', 'string'],
            'jumlah' => ['nullable', 'integer', 'min:1'],
        ]);

        $cart = $this->transaksiService->addToCart(
            (int) $validated['id_menu'],
            (string) ($validated['varian_sambal'] ?? 'tidak_ada'),
            (int) ($validated['jumlah'] ?? 1),
        );

        if ($request->expectsJson()) {
            return response()->json(['cart' => $cart]);
        }

        return redirect()->route('kasir.index', $request->only(['search', 'kategori']));
    }

    public function updateCart(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string'],
            'jumlah' => ['required', 'integer', 'min:0'],
        ]);

        $cart = $this->transaksiService->updateCartItemQty(
            $validated['key'],
            (int) $validated['jumlah'],
        );

        if ($request->expectsJson()) {
            return response()->json(['cart' => $cart]);
        }

        return redirect()->route('kasir.index');
    }

    public function removeCart(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string'],
        ]);

        $cart = $this->transaksiService->removeCartItem($validated['key']);

        if ($request->expectsJson()) {
            return response()->json(['cart' => $cart]);
        }

        return redirect()->route('kasir.index');
    }

    public function setLayanan(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'jenis_layanan' => ['required', 'string'],
        ]);

        $cart = $this->transaksiService->setJenisLayanan($validated['jenis_layanan']);

        if ($request->expectsJson()) {
            return response()->json(['cart' => $cart]);
        }

        return redirect()->route('kasir.index');
    }

    public function clearCart(Request $request): JsonResponse|RedirectResponse
    {
        $this->transaksiService->clearCart();

        if ($request->expectsJson()) {
            return response()->json(['cart' => $this->transaksiService->getCartState()]);
        }

        return redirect()->route('kasir.index');
    }

    public function payment(): View|RedirectResponse
    {
        $cart = $this->transaksiService->getCartState();

        if (empty($cart['items'])) {
            return redirect()
                ->route('kasir.index')
                ->withErrors(['cart' => 'Keranjang pesanan masih kosong. Tambahkan menu terlebih dahulu.']);
        }

        return view('kasir.pembayaran', [
            'cart' => $cart,
            'previewNoTransaksi' => $this->transaksiService->previewNextNoTransaksi(),
        ]);
    }

    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        $transaksi = $this->transaksiService->checkout(
            $request->user(),
            $request->validated(),
        );

        $this->transaksiService->clearCart();

        return redirect()
            ->route('kasir.nota', $transaksi->id_transaksi)
            ->with('status', "Transaksi {$transaksi->no_transaksi} berhasil disimpan.");
    }

    public function nota(int $idTransaksi): View
    {
        $transaksi = $this->transaksiService->getTransactionForNota($idTransaksi);

        if (! $transaksi) {
            abort(404, 'Nota transaksi tidak ditemukan.');
        }

        return view('kasir.nota', [
            'transaksi' => $transaksi,
        ]);
    }
}
