<?php

namespace App\Services;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use App\Repositories\MenuRepository;
use App\Repositories\TransaksiRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiService
{
    public const CART_SESSION_KEY = 'siayam_pos_cart';
    public const LAYANAN_SESSION_KEY = 'siayam_pos_layanan';

    public function __construct(
        private readonly TransaksiRepository $transaksiRepository,
        private readonly MenuRepository $menuRepository,
    ) {}

    public function getCartState(): array
    {
        $items = session(self::CART_SESSION_KEY, []);
        $jenisLayanan = session(self::LAYANAN_SESSION_KEY, Transaksi::LAYANAN_DINE_IN);

        $total = 0;
        $totalQty = 0;

        foreach ($items as &$item) {
            $item['subtotal'] = (int) $item['harga'] * (int) $item['jumlah'];
            $total += $item['subtotal'];
            $totalQty += (int) $item['jumlah'];
        }
        unset($item);

        return [
            'items' => array_values($items),
            'jenis_layanan' => $jenisLayanan,
            'total_bayar' => $total,
            'total_qty' => $totalQty,
        ];
    }

    public function setJenisLayanan(string $jenisLayanan): array
    {
        if (! in_array($jenisLayanan, [Transaksi::LAYANAN_DINE_IN, Transaksi::LAYANAN_TAKEAWAY], true)) {
            throw ValidationException::withMessages([
                'jenis_layanan' => 'Jenis layanan tidak valid.',
            ]);
        }

        session([self::LAYANAN_SESSION_KEY => $jenisLayanan]);

        return $this->getCartState();
    }

    public function addToCart(int $idMenu, string $varianSambal = DetailTransaksi::VARIAN_TIDAK_ADA, int $jumlah = 1): array
    {
        if ($jumlah < 1) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah pesanan harus lebih dari 0.',
            ]);
        }

        $menu = $this->menuRepository->findById($idMenu);

        if (! $menu || ! $menu->status_aktif) {
            throw ValidationException::withMessages([
                'id_menu' => 'Menu tidak tersedia atau sedang dinonaktifkan.',
            ]);
        }

        if ($menu->punya_varian_sambal) {
            if (! in_array($varianSambal, [DetailTransaksi::VARIAN_MERAH, DetailTransaksi::VARIAN_HIJAU], true)) {
                throw ValidationException::withMessages([
                    'varian_sambal' => 'Pilih varian Sambal Merah atau Sambal Hijau untuk menu ini.',
                ]);
            }
        } else {
            $varianSambal = DetailTransaksi::VARIAN_TIDAK_ADA;
        }

        $cart = session(self::CART_SESSION_KEY, []);
        $key = $this->cartKey($menu->id_menu, $varianSambal);

        if (isset($cart[$key])) {
            $cart[$key]['jumlah'] += $jumlah;
            $cart[$key]['harga'] = (int) $menu->harga;
            $cart[$key]['nama_menu'] = $menu->nama_menu;
        } else {
            $cart[$key] = [
                'key' => $key,
                'id_menu' => (int) $menu->id_menu,
                'nama_menu' => $menu->nama_menu,
                'harga' => (int) $menu->harga,
                'varian_sambal' => $varianSambal,
                'punya_varian_sambal' => (bool) $menu->punya_varian_sambal,
                'jumlah' => $jumlah,
            ];
        }

        session([self::CART_SESSION_KEY => $cart]);

        return $this->getCartState();
    }

    public function updateCartItemQty(string $key, int $jumlah): array
    {
        $cart = session(self::CART_SESSION_KEY, []);

        if (! isset($cart[$key])) {
            return $this->getCartState();
        }

        if ($jumlah <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key]['jumlah'] = $jumlah;
        }

        session([self::CART_SESSION_KEY => $cart]);

        return $this->getCartState();
    }

    public function removeCartItem(string $key): array
    {
        $cart = session(self::CART_SESSION_KEY, []);
        unset($cart[$key]);
        session([self::CART_SESSION_KEY => $cart]);

        return $this->getCartState();
    }

    public function clearCart(): void
    {
        session()->forget([self::CART_SESSION_KEY, self::LAYANAN_SESSION_KEY]);
    }

    public function previewNextNoTransaksi(?Carbon $now = null): string
    {
        $date = ($now ?? now())->format('Ymd');
        $prefix = 'TRX-'.$date.'-';
        $latest = Transaksi::where('no_transaksi', 'like', $prefix.'%')
            ->orderByDesc('no_transaksi')
            ->value('no_transaksi');

        $nextNumber = $latest ? ((int) substr($latest, -3)) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function checkout(User $user, array $payload): Transaksi
    {
        $rawItems = $payload['items'] ?? $this->getCartState()['items'];

        if (empty($rawItems) || ! is_array($rawItems)) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang pesanan tidak boleh kosong.',
            ]);
        }

        $jenisLayanan = $payload['jenis_layanan'] ?? Transaksi::LAYANAN_DINE_IN;
        if (! in_array($jenisLayanan, [Transaksi::LAYANAN_DINE_IN, Transaksi::LAYANAN_TAKEAWAY], true)) {
            throw ValidationException::withMessages([
                'jenis_layanan' => 'Jenis layanan harus Dine-In atau Takeaway.',
            ]);
        }

        $metodeBayar = $payload['metode_bayar'] ?? '';
        if (! in_array($metodeBayar, [Transaksi::METODE_CASH, Transaksi::METODE_QRIS], true)) {
            throw ValidationException::withMessages([
                'metode_bayar' => 'Metode pembayaran harus Cash atau QRIS.',
            ]);
        }

        $menuIds = array_values(array_unique(array_map(fn ($item) => (int) ($item['id_menu'] ?? 0), $rawItems)));
        $menus = $this->menuRepository->findManyActiveByIds($menuIds);

        $preparedDetails = [];
        $totalBayar = 0;

        foreach ($rawItems as $index => $item) {
            $idMenu = (int) ($item['id_menu'] ?? 0);
            $jumlah = (int) ($item['jumlah'] ?? 0);
            $varian = (string) ($item['varian_sambal'] ?? DetailTransaksi::VARIAN_TIDAK_ADA);

            if ($jumlah <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.jumlah" => 'Jumlah setiap item harus lebih dari 0.',
                ]);
            }

            $menu = $menus->get($idMenu);
            if (! $menu) {
                throw ValidationException::withMessages([
                    "items.{$index}.id_menu" => 'Menu tidak ditemukan atau sudah dinonaktifkan.',
                ]);
            }

            if ($menu->punya_varian_sambal) {
                if (! in_array($varian, [DetailTransaksi::VARIAN_MERAH, DetailTransaksi::VARIAN_HIJAU], true)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.varian_sambal" => "Pilih Sambal Merah atau Hijau untuk {$menu->nama_menu}.",
                    ]);
                }
            } else {
                $varian = DetailTransaksi::VARIAN_TIDAK_ADA;
            }

            // Copy unit price at transaction time so future price edits never affect historical records.
            $hargaSatuan = (int) $menu->harga;
            $subtotal = $hargaSatuan * $jumlah;
            $totalBayar += $subtotal;

            $preparedDetails[] = [
                'id_menu' => $menu->id_menu,
                'varian_sambal' => $varian,
                'jumlah' => $jumlah,
                'harga_satuan' => $hargaSatuan,
                'subtotal' => $subtotal,
            ];
        }

        if ($metodeBayar === Transaksi::METODE_CASH) {
            $jumlahDibayar = (int) ($payload['jumlah_dibayar'] ?? 0);
            if ($jumlahDibayar < $totalBayar) {
                throw ValidationException::withMessages([
                    'jumlah_dibayar' => 'Uang tunai yang diterima tidak boleh kurang dari total tagihan.',
                ]);
            }
            $kembalian = $jumlahDibayar - $totalBayar;
        } else {
            $qrisConfirmed = filter_var($payload['qris_confirmed'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (! $qrisConfirmed) {
                throw ValidationException::withMessages([
                    'qris_confirmed' => 'Pembayaran QRIS wajib dicentang konfirmasi oleh kasir.',
                ]);
            }
            $jumlahDibayar = $totalBayar;
            $kembalian = 0;
        }

        return DB::transaction(function () use ($user, $jenisLayanan, $totalBayar, $metodeBayar, $jumlahDibayar, $kembalian, $preparedDetails) {
            $now = now();
            $noTransaksi = $this->generateNextNoTransaksi($now);

            $transaksi = $this->transaksiRepository->createTransaksi([
                'no_transaksi' => $noTransaksi,
                'id_user' => $user->id_user,
                'waktu_transaksi' => $now,
                'jenis_layanan' => $jenisLayanan,
                'total_bayar' => $totalBayar,
                'metode_bayar' => $metodeBayar,
                'jumlah_dibayar' => $jumlahDibayar,
                'kembalian' => $kembalian,
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'catatan_koreksi' => null,
            ]);

            foreach ($preparedDetails as $detail) {
                $this->transaksiRepository->createDetail([
                    'id_transaksi' => $transaksi->id_transaksi,
                    ...$detail,
                ]);
            }

            return $this->transaksiRepository->findWithDetailsById($transaksi->id_transaksi);
        });
    }

    public function getTransactionForNota(int $idTransaksi): ?Transaksi
    {
        return $this->transaksiRepository->findWithDetailsById($idTransaksi);
    }

    public function getHistory(array $filters): LengthAwarePaginator
    {
        return $this->transaksiRepository->paginateHistory($filters);
    }

    public function cancelTransaksi(int $idTransaksi, string $catatanKoreksi): Transaksi
    {
        $catatan = trim($catatanKoreksi);

        if ($catatan === '') {
            throw ValidationException::withMessages([
                'catatan_koreksi' => 'Catatan alasan pembatalan wajib diisi.',
            ]);
        }

        $transaksi = $this->transaksiRepository->findWithDetailsById($idTransaksi);

        if (! $transaksi) {
            throw ValidationException::withMessages([
                'transaksi' => 'Transaksi tidak ditemukan.',
            ]);
        }

        if ($transaksi->isDibatalkan()) {
            throw ValidationException::withMessages([
                'transaksi' => 'Transaksi ini sudah dibatalkan sebelumnya.',
            ]);
        }

        return $this->transaksiRepository->update($transaksi, [
            'status_transaksi' => Transaksi::STATUS_DIBATALKAN,
            'catatan_koreksi' => $catatan,
        ]);
    }

    private function cartKey(int $idMenu, string $varianSambal): string
    {
        return $idMenu.'_'.$varianSambal;
    }

    private function generateNextNoTransaksi(Carbon $now): string
    {
        $prefix = 'TRX-'.$now->format('Ymd').'-';
        $latest = $this->transaksiRepository->getLatestNoTransaksiByPrefix($prefix);
        $nextNumber = $latest ? ((int) substr($latest, -3)) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
