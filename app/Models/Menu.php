<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    public const KATEGORI_LIST = [
        'Paket Ayam',
        'Tambahan',
        'Minuman',
    ];

    protected $table = 'tb_menu';

    protected $primaryKey = 'id_menu';

    protected $fillable = [
        'nama_menu',
        'kategori',
        'harga',
        'foto_menu',
        'punya_varian_sambal',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'punya_varian_sambal' => 'boolean',
            'status_aktif' => 'boolean',
        ];
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_menu', 'id_menu');
    }
}
