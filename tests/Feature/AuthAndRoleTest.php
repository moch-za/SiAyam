<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_inactive_user_restrictions(): void
    {
        $kasir = User::create([
            'nama_lengkap' => 'Nadia',
            'username' => 'kasir_nadia',
            'password_hash' => Hash::make('password123'),
            'role' => 'kasir',
            'status_aktif' => true,
        ]);

        $inactive = User::create([
            'nama_lengkap' => 'Nonaktif',
            'username' => 'kasir_nonaktif',
            'password_hash' => Hash::make('password123'),
            'role' => 'kasir',
            'status_aktif' => false,
        ]);

        // Unauthenticated redirects to login
        $this->get('/kasir')->assertRedirect('/login');

        // Wrong password rejected
        $this->post('/login', [
            'username' => 'kasir_nadia',
            'password' => 'salah',
        ])->assertSessionHasErrors('username');

        // Inactive user rejected
        $this->post('/login', [
            'username' => 'kasir_nonaktif',
            'password' => 'password123',
        ])->assertSessionHasErrors('username');

        // Valid kasir login succeeds
        $this->post('/login', [
            'username' => 'kasir_nadia',
            'password' => 'password123',
        ])->assertRedirect('/kasir');

        $this->assertAuthenticatedAs($kasir);
    }

    public function test_role_middleware_enforced_on_sensitive_routes(): void
    {
        $kasir = User::create([
            'nama_lengkap' => 'Nadia',
            'username' => 'kasir_nadia',
            'password_hash' => Hash::make('password123'),
            'role' => 'kasir',
            'status_aktif' => true,
        ]);

        $pemilik = User::create([
            'nama_lengkap' => 'Daffa',
            'username' => 'pemilik_daffa',
            'password_hash' => Hash::make('password123'),
            'role' => 'pemilik',
            'status_aktif' => true,
        ]);

        // Kasir allowed on POS, history, stok, daily closing
        $this->actingAs($kasir)->get('/kasir')->assertOk();
        $this->actingAs($kasir)->get('/riwayat')->assertOk();
        $this->actingAs($kasir)->get('/stok')->assertOk();
        $this->actingAs($kasir)->get('/closing')->assertOk();

        // Kasir forbidden on owner-only routes
        $this->actingAs($kasir)->get('/menu')->assertForbidden();
        $this->actingAs($kasir)->get('/pengguna')->assertForbidden();
        $this->actingAs($kasir)->get('/laporan/bulanan')->assertForbidden();
        $this->actingAs($kasir)->post('/riwayat/1/batal', ['catatan_koreksi' => 'Coba batal'])->assertForbidden();

        // Pemilik allowed everywhere
        $this->actingAs($pemilik)->get('/menu')->assertOk();
        $this->actingAs($pemilik)->get('/pengguna')->assertOk();
        $this->actingAs($pemilik)->get('/laporan/bulanan')->assertOk();
    }
}
