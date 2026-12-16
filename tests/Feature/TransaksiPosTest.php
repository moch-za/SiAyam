<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TransaksiPosTest extends TestCase
{
    use RefreshDatabase;

    private User $kasir;
    private User $pemilik;
    private Menu $ayamBawang;
    private Menu $kolGoreng;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kasir = User::create([
            'nama_lengkap' => 'Nadia',
            'username' => 'kasir_nadia',
            'password_hash' => Hash::make('password123'),
            'role' => 'kasir',
            'status_aktif' => true,
        ]);

        $this->pemilik = User::create([
            'nama_lengkap' => 'Daffa',
            'username' => 'pemilik_daffa',
            'password_hash' => Hash::make('password123'),
            'role' => 'pemilik',
            'status_aktif' => true,
        ]);

        $this->ayamBawang = Menu::create([
            'nama_menu' => 'Nasi Ayam Bawang Putih',
            'kategori' => 'Paket Ayam',
            'harga' => 15000,
            'punya_varian_sambal' => true,
            'status_aktif' => true,
        ]);

        $this->kolGoreng = Menu::create([
            'nama_menu' => 'Extra Kol Goreng',
            'kategori' => 'Tambahan',
            'harga' => 5000,
            'punya_varian_sambal' => false,
            'status_aktif' => true,
        ]);
    }

    public function test_checkout_validation_rules(): void
    {
        // Empty cart rejected
        $this->actingAs($this->kasir)
            ->post('/pembayaran', [
                'jenis_layanan' => 'dine_in',
                'metode_bayar' => 'cash',
                'jumlah_dibayar' => 20000,
            ])
            ->assertSessionHasErrors('items');

        // Cash less than total rejected
        $this->actingAs($this->kasir)
            ->post('/pembayaran', [
                'jenis_layanan' => 'dine_in',
                'metode_bayar' => 'cash',
                'jumlah_dibayar' => 10000,
                'items' => [
                    ['id_menu' => $this->ayamBawang->id_menu, 'jumlah' => 1, 'varian_sambal' => 'merah'],
                ],
            ])
            ->assertSessionHasErrors('jumlah_dibayar');

        // QRIS without manual confirmation rejected
        $this->actingAs($this->kasir)
            ->post('/pembayaran', [
                'jenis_layanan' => 'takeaway',
                'metode_bayar' => 'qris',
                'qris_confirmed' => false,
                'items' => [
                    ['id_menu' => $this->ayamBawang->id_menu, 'jumlah' => 1, 'varian_sambal' => 'hijau'],
                ],
            ])
            ->assertSessionHasErrors('qris_confirmed');
    }

    public function test_cash_checkout_qris_checkout_and_price_snapshot_immutability(): void
    {
        // Add to session cart & checkout with Cash
        $this->actingAs($this->kasir)->post('/kasir/cart/add', [
            'id_menu' => $this->ayamBawang->id_menu,
            'varian_sambal' => 'merah',
            'jumlah' => 2,
        ])->assertRedirect();

        $this->actingAs($this->kasir)->post('/kasir/cart/add', [
            'id_menu' => $this->kolGoreng->id_menu,
            'varian_sambal' => 'tidak_ada',
            'jumlah' => 1,
        ])->assertRedirect();

        $response = $this->actingAs($this->kasir)->post('/pembayaran', [
            'jenis_layanan' => 'dine_in',
            'metode_bayar' => 'cash',
            'jumlah_dibayar' => 50000,
        ]);

        $trx = Transaksi::first();
        $this->assertNotNull($trx);
        $response->assertRedirect(route('kasir.nota', $trx->id_transaksi));

        $this->assertSame(35000, $trx->total_bayar);
        $this->assertSame(50000, $trx->jumlah_dibayar);
        $this->assertSame(15000, $trx->kembalian);
        $this->assertSame('selesai', $trx->status_transaksi);
        $this->assertStringStartsWith('TRX-'.now()->format('Ymd').'-001', $trx->no_transaksi);

        // Update menu price later: historical detail price MUST stay 15000
        $this->actingAs($this->pemilik)->put("/menu/{$this->ayamBawang->id_menu}", [
            'nama_menu' => 'Nasi Ayam Bawang Putih',
            'kategori' => 'Paket Ayam',
            'harga' => 20000,
            'punya_varian_sambal' => '1',
            'status_aktif' => '1',
        ])->assertRedirect();

        $detail = $trx->details()->where('id_menu', $this->ayamBawang->id_menu)->first();
        $this->assertSame(15000, $detail->harga_satuan);
        $this->assertSame(30000, $detail->subtotal);
    }

    public function test_cancellation_requires_note_and_excludes_from_closing(): void
    {
        // Create 1 valid Cash + 1 Cash that will be cancelled
        $this->actingAs($this->kasir)->post('/pembayaran', [
            'jenis_layanan' => 'dine_in',
            'metode_bayar' => 'cash',
            'jumlah_dibayar' => 20000,
            'items' => [
                ['id_menu' => $this->ayamBawang->id_menu, 'jumlah' => 1, 'varian_sambal' => 'merah'],
            ],
        ]);

        $this->actingAs($this->kasir)->post('/pembayaran', [
            'jenis_layanan' => 'takeaway',
            'metode_bayar' => 'qris',
            'qris_confirmed' => true,
            'items' => [
                ['id_menu' => $this->kolGoreng->id_menu, 'jumlah' => 2, 'varian_sambal' => 'tidak_ada'],
            ],
        ]);

        $secondTrx = Transaksi::orderByDesc('id_transaksi')->first();

        // Cancel without note fails
        $this->actingAs($this->pemilik)
            ->post("/riwayat/{$secondTrx->id_transaksi}/batal", ['catatan_koreksi' => ''])
            ->assertSessionHasErrors('catatan_koreksi');

        // Cancel with valid note updates status, does not delete
        $this->actingAs($this->pemilik)
            ->post("/riwayat/{$secondTrx->id_transaksi}/batal", [
                'catatan_koreksi' => 'Salah input order oleh kasir',
            ])
            ->assertRedirect();

        $secondTrx->refresh();
        $this->assertSame('dibatalkan', $secondTrx->status_transaksi);
        $this->assertSame('Salah input order oleh kasir', $secondTrx->catatan_koreksi);
        $this->assertDatabaseCount('tb_transaksi', 2);

        // Daily closing only counts the valid 15.000 transaction
        $closingPage = $this->actingAs($this->kasir)->get('/closing');
        $closingPage->assertOk();
        $closingPage->assertSee('Rp 15.000');
        $closingPage->assertSee('1 transaksi selesai (1 batal)');
    }
}
