<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'tb_users';

    protected $primaryKey = 'id_user';

    protected $authPasswordName = 'password_hash';

    protected $rememberTokenName = '';

    protected $fillable = [
        'nama_lengkap',
        'username',
        'password_hash',
        'role',
        'status_aktif',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return $this->authPasswordName;
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function getRememberTokenName(): string
    {
        return $this->rememberTokenName;
    }

    public function isPemilik(): bool
    {
        return $this->role === 'pemilik';
    }

    public function isKasir(): bool
    {
        return $this->role === 'kasir';
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_user', 'id_user');
    }

    public function stokPeriodik(): HasMany
    {
        return $this->hasMany(StokPeriodik::class, 'id_user', 'id_user');
    }
}
