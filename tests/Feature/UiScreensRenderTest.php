<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiScreensRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_ui_screens_render_without_errors(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pemilik = User::where('username', 'pemilik_daffa')->firstOrFail();
        $kasir = User::where('username', 'kasir_nadia')->firstOrFail();
        $menu = \App\Models\Menu::where('punya_varian_sambal', true)->firstOrFail();
        $trx = Transaksi::firstOrFail();

        // UI-01 Login
        $this->get('/login')->assertOk()->assertSee('Masuk ke Akun Pengguna');

        // UI-02 Kasir
        $this->actingAs($kasir)->get('/kasir')->assertOk()->assertSee('Keranjang Pesanan Aktif');

        // Add item and check UI-03 Pembayaran & Nota
        $this->actingAs($kasir)->post('/kasir/cart/add', [
            'id_menu' => $menu->id_menu,
            'varian_sambal' => 'merah',
            'jumlah' => 1,
        ])->assertRedirect();

        $this->actingAs($kasir)->get('/pembayaran')->assertOk()->assertSee('Konfirmasi Pembayaran');
        $this->actingAs($kasir)->get("/nota/{$trx->id_transaksi}")->assertOk()->assertSee('SIAYAM BLANG PULO');

        // UI-04 Riwayat (cancelled row rendered with pink class + strikethrough)
        $this->actingAs($kasir)->get('/riwayat')
            ->assertOk()
            ->assertSee('row-cancelled')
            ->assertSee('amount-cancelled');

        // UI-05 Stok
        $this->actingAs($kasir)->get('/stok')->assertOk()->assertSee('Catat Stok Bahan');

        // UI-06 Closing Harian & Laporan Bulanan
        $this->actingAs($kasir)->get('/closing')->assertOk()->assertSee('TOTAL OMZET VALID');
        $this->actingAs($pemilik)->get('/laporan/bulanan')->assertOk()->assertSee('Laporan Bulanan');

        // UI-07 Kelola Menu & UI-08 Kelola Pengguna
        $this->actingAs($pemilik)->get('/menu')->assertOk()->assertSee('Daftar Menu Warung');
        $this->actingAs($pemilik)->get('/pengguna')->assertOk()->assertSee('Daftar Pengguna Sistem');
    }
}
