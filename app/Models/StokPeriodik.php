<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokPeriodik extends Model
{
    public const AKTIVITAS_PEMBELIAN = 'pembelian';
    public const AKTIVITAS_STOCK_OPNAME = 'stock_opname';

    protected $table = 'tb_stok_periodik';

    protected $primaryKey = 'id_stok';

    protected $fillable = [
        'id_user',
        'tanggal_catat',
        'nama_bahan',
        'jumlah_stok',
        'satuan',
        'jenis_aktivitas',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_catat' => 'date',
            'jumlah_stok' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
