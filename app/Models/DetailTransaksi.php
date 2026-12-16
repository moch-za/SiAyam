<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksi extends Model
{
    public const VARIAN_MERAH = 'merah';
    public const VARIAN_HIJAU = 'hijau';
    public const VARIAN_TIDAK_ADA = 'tidak_ada';

    protected $table = 'tb_detail_transaksi';

    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'id_transaksi',
        'id_menu',
        'varian_sambal',
        'jumlah',
        'harga_satuan',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    public function labelVarian(): string
    {
        return match ($this->varian_sambal) {
            self::VARIAN_MERAH => 'Sambal Merah',
            self::VARIAN_HIJAU => 'Sambal Hijau',
            default => 'Tanpa varian',
        };
    }
}
