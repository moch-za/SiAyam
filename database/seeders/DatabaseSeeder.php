<?php

namespace Database\Seeders;

use App\Models\DetailTransaksi;
use App\Models\Menu;
use App\Models\StokPeriodik;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pemilik = User::updateOrCreate(
            ['username' => 'pemilik_daffa'],
            [
                'nama_lengkap' => 'Daffa',
                'password_hash' => Hash::make('password123'),
                'role' => 'pemilik',
                'status_aktif' => true,
            ]
        );

        $kasirNadia = User::updateOrCreate(
            ['username' => 'kasir_nadia'],
            [
                'nama_lengkap' => 'Nadia',
                'password_hash' => Hash::make('password123'),
                'role' => 'kasir',
                'status_aktif' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir_rizki'],
            [
                'nama_lengkap' => 'Rizki',
                'password_hash' => Hash::make('password123'),
                'role' => 'kasir',
                'status_aktif' => true,
            ]
        );

        $menuItems = [
            [
                'nama_menu' => 'Nasi Ayam Bawang Putih',
                'kategori' => 'Paket Ayam',
                'harga' => 15000,
                'punya_varian_sambal' => true,
                'status_aktif' => true,
            ],
            [
                'nama_menu' => 'Nasi Ayam Crispy',
                'kategori' => 'Paket Ayam',
                'harga' => 15000,
                'punya_varian_sambal' => true,
                'status_aktif' => true,
            ],
            [
                'nama_menu' => 'Nasi Ayam Original',
                'kategori' => 'Paket Ayam',
                'harga' => 15000,
                'punya_varian_sambal' => true,
                'status_aktif' => true,
            ],
            [
                'nama_menu' => 'Nasi Ayam Daun Jeruk',
                'kategori' => 'Paket Ayam',
                'harga' => 17000,
                'punya_varian_sambal' => true,
                'status_aktif' => true,
            ],
            [
                'nama_menu' => 'Extra Sambal',
                'kategori' => 'Tambahan',
                'harga' => 3000,
                'punya_varian_sambal' => true,
                'status_aktif' => true,
            ],
            [
                'nama_menu' => 'Extra Kol Goreng',
                'kategori' => 'Tambahan',
                'harga' => 5000,
                'punya_varian_sambal' => false,
                'status_aktif' => true,
            ],
            [
                'nama_menu' => 'Es Teh Manis',
                'kategori' => 'Minuman',
                'harga' => 5000,
                'punya_varian_sambal' => false,
                'status_aktif' => true,
            ],
            [
                'nama_menu' => 'Air Mineral',
                'kategori' => 'Minuman',
                'harga' => 4000,
                'punya_varian_sambal' => false,
                'status_aktif' => true,
            ],
        ];

        $menus = [];
        foreach ($menuItems as $item) {
            $menus[$item['nama_menu']] = Menu::updateOrCreate(
                ['nama_menu' => $item['nama_menu']],
                $item
            );
        }

        // Contoh stok periodik awal
        if (StokPeriodik::count() === 0) {
            StokPeriodik::create([
                'id_user' => $pemilik->id_user,
                'tanggal_catat' => now()->format('Y-m-d'),
                'nama_bahan' => 'Ayam Potong Segar',
                'jumlah_stok' => 25.00,
                'satuan' => 'kg',
                'jenis_aktivitas' => StokPeriodik::AKTIVITAS_PEMBELIAN,
                'keterangan' => 'Pembelian pagi dari pasar Blang Pulo',
            ]);

            StokPeriodik::create([
                'id_user' => $kasirNadia->id_user,
                'tanggal_catat' => now()->format('Y-m-d'),
                'nama_bahan' => 'Cabai Merah & Hijau',
                'jumlah_stok' => 4.50,
                'satuan' => 'kg',
                'jenis_aktivitas' => StokPeriodik::AKTIVITAS_STOCK_OPNAME,
                'keterangan' => 'Stock fisik sebelum jam buka warung',
            ]);
        }

        // Contoh transaksi awal hari ini untuk demonstrasi laporan & riwayat
        if (Transaksi::count() === 0) {
            $datePrefix = now()->format('Ymd');

            $trx1 = Transaksi::create([
                'no_transaksi' => "TRX-{$datePrefix}-001",
                'id_user' => $kasirNadia->id_user,
                'waktu_transaksi' => now()->subHours(2),
                'jenis_layanan' => Transaksi::LAYANAN_DINE_IN,
                'total_bayar' => 52000,
                'metode_bayar' => Transaksi::METODE_CASH,
                'jumlah_dibayar' => 60000,
                'kembalian' => 8000,
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'catatan_koreksi' => null,
            ]);

            DetailTransaksi::create([
                'id_transaksi' => $trx1->id_transaksi,
                'id_menu' => $menus['Nasi Ayam Bawang Putih']->id_menu,
                'varian_sambal' => DetailTransaksi::VARIAN_MERAH,
                'jumlah' => 2,
                'harga_satuan' => 15000,
                'subtotal' => 30000,
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx1->id_transaksi,
                'id_menu' => $menus['Nasi Ayam Daun Jeruk']->id_menu,
                'varian_sambal' => DetailTransaksi::VARIAN_HIJAU,
                'jumlah' => 1,
                'harga_satuan' => 17000,
                'subtotal' => 17000,
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx1->id_transaksi,
                'id_menu' => $menus['Extra Kol Goreng']->id_menu,
                'varian_sambal' => DetailTransaksi::VARIAN_TIDAK_ADA,
                'jumlah' => 1,
                'harga_satuan' => 5000,
                'subtotal' => 5000,
            ]);

            $trx2 = Transaksi::create([
                'no_transaksi' => "TRX-{$datePrefix}-002",
                'id_user' => $kasirNadia->id_user,
                'waktu_transaksi' => now()->subHour(),
                'jenis_layanan' => Transaksi::LAYANAN_TAKEAWAY,
                'total_bayar' => 35000,
                'metode_bayar' => Transaksi::METODE_QRIS,
                'jumlah_dibayar' => 35000,
                'kembalian' => 0,
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'catatan_koreksi' => null,
            ]);

            DetailTransaksi::create([
                'id_transaksi' => $trx2->id_transaksi,
                'id_menu' => $menus['Nasi Ayam Crispy']->id_menu,
                'varian_sambal' => DetailTransaksi::VARIAN_MERAH,
                'jumlah' => 2,
                'harga_satuan' => 15000,
                'subtotal' => 30000,
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx2->id_transaksi,
                'id_menu' => $menus['Es Teh Manis']->id_menu,
                'varian_sambal' => DetailTransaksi::VARIAN_TIDAK_ADA,
                'jumlah' => 1,
                'harga_satuan' => 5000,
                'subtotal' => 5000,
            ]);

            $trx3 = Transaksi::create([
                'no_transaksi' => "TRX-{$datePrefix}-003",
                'id_user' => $kasirNadia->id_user,
                'waktu_transaksi' => now()->subMinutes(30),
                'jenis_layanan' => Transaksi::LAYANAN_DINE_IN,
                'total_bayar' => 15000,
                'metode_bayar' => Transaksi::METODE_CASH,
                'jumlah_dibayar' => 20000,
                'kembalian' => 5000,
                'status_transaksi' => Transaksi::STATUS_DIBATALKAN,
                'catatan_koreksi' => 'Pelanggan mengganti pesanan ke paket Daun Jeruk',
            ]);

            DetailTransaksi::create([
                'id_transaksi' => $trx3->id_transaksi,
                'id_menu' => $menus['Nasi Ayam Original']->id_menu,
                'varian_sambal' => DetailTransaksi::VARIAN_HIJAU,
                'jumlah' => 1,
                'harga_satuan' => 15000,
                'subtotal' => 15000,
            ]);
        }
    }
}
