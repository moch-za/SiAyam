<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const LAYANAN_DINE_IN = 'dine_in';
    public const LAYANAN_TAKEAWAY = 'takeaway';

    public const METODE_CASH = 'cash';
    public const METODE_QRIS = 'qris';

    protected $table = 'tb_transaksi';

    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'no_transaksi',
        'id_user',
        'waktu_transaksi',
        'jenis_layanan',
        'total_bayar',
        'metode_bayar',
        'jumlah_dibayar',
        'kembalian',
        'status_transaksi',
        'catatan_koreksi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_transaksi' => 'datetime',
            'total_bayar' => 'integer',
            'jumlah_dibayar' => 'integer',
            'kembalian' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function isDibatalkan(): bool
    {
        return $this->status_transaksi === self::STATUS_DIBATALKAN;
    }
}
