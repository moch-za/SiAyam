<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\StokPeriodik;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MenuStokUserTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = User::create([
            'nama_lengkap' => 'Daffa',
            'username' => 'pemilik_daffa',
            'password_hash' => Hash::make('password123'),
            'role' => 'pemilik',
            'status_aktif' => true,
        ]);

        $this->kasir = User::create([
            'nama_lengkap' => 'Nadia',
            'username' => 'kasir_nadia',
            'password_hash' => Hash::make('password123'),
            'role' => 'kasir',
            'status_aktif' => true,
        ]);
    }

    public function test_pemilik_can_create_and_toggle_menu_without_deletion(): void
    {
        $this->actingAs($this->pemilik)->post('/menu', [
            'nama_menu' => 'Nasi Ayam Bakar',
            'kategori' => 'Paket Ayam',
            'harga' => 18000,
            'punya_varian_sambal' => '1',
            'status_aktif' => '1',
        ])->assertRedirect('/menu');

        $menu = Menu::where('nama_menu', 'Nasi Ayam Bakar')->firstOrFail();
        $this->assertTrue($menu->status_aktif);

        $this->actingAs($this->pemilik)->patch("/menu/{$menu->id_menu}/status")->assertRedirect('/menu');
        $menu->refresh();
        $this->assertFalse($menu->status_aktif);
    }

    public function test_pemilik_can_upload_menu_photo_and_menu_card_displays_it(): void
    {
        Storage::fake('public');

        $this->actingAs($this->pemilik)->post('/menu', [
            'nama_menu' => 'Nasi Ayam Bakar',
            'kategori' => 'Paket Ayam',
            'harga' => 18000,
            'foto_menu' => UploadedFile::fake()->image('nasi-ayam.jpg'),
        ])->assertRedirect('/menu');

        $menu = Menu::where('nama_menu', 'Nasi Ayam Bakar')->firstOrFail();
        $photoPath = $menu->foto_menu;

        $this->assertNotNull($photoPath);
        Storage::disk('public')->assertExists($photoPath);

        $this->actingAs($this->pemilik)->put("/menu/{$menu->id_menu}", [
            'nama_menu' => $menu->nama_menu,
            'kategori' => $menu->kategori,
            'harga' => $menu->harga,
        ])->assertRedirect('/menu');

        $menu->refresh();
        $this->assertSame($photoPath, $menu->foto_menu);

        $this->actingAs($this->kasir)->get('/kasir')
            ->assertOk()
            ->assertSee(Storage::url($photoPath));
    }

    public function test_kasir_can_record_periodic_stock(): void
    {
        $this->actingAs($this->kasir)->post('/stok', [
            'tanggal_catat' => now()->format('Y-m-d'),
            'nama_bahan' => 'Minyak Goreng',
            'jumlah_stok' => 10,
            'satuan' => 'liter',
            'jenis_aktivitas' => 'pembelian',
            'keterangan' => 'Pembelian stok harian',
        ])->assertRedirect('/stok');

        $this->assertDatabaseHas('tb_stok_periodik', [
            'nama_bahan' => 'Minyak Goreng',
            'id_user' => $this->kasir->id_user,
            'jenis_aktivitas' => 'pembelian',
        ]);
    }

    public function test_pemilik_can_manage_users_and_cannot_deactivate_last_owner(): void
    {
        $this->actingAs($this->pemilik)->post('/pengguna', [
            'nama_lengkap' => 'Kasir Baru',
            'username' => 'kasir_baru',
            'password' => 'rahasia123',
            'role' => 'kasir',
            'status_aktif' => '1',
        ])->assertRedirect('/pengguna');

        $baru = User::where('username', 'kasir_baru')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $baru->password_hash));

        // Cannot deactivate self (also last active pemilik)
        $this->actingAs($this->pemilik)->put("/pengguna/{$this->pemilik->id_user}", [
            'nama_lengkap' => 'Daffa',
            'username' => 'pemilik_daffa',
            'role' => 'pemilik',
            'status_aktif' => '0',
        ])->assertSessionHasErrors('status_aktif');
    }

    public function test_foreign_key_on_delete_restrict_prevents_deleting_referenced_user(): void
    {
        StokPeriodik::create([
            'id_user' => $this->kasir->id_user,
            'tanggal_catat' => now()->format('Y-m-d'),
            'nama_bahan' => 'Beras',
            'jumlah_stok' => 10,
            'satuan' => 'kg',
            'jenis_aktivitas' => 'pembelian',
        ]);

        $this->expectException(QueryException::class);
        $this->kasir->delete();
    }
}
