<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $timestamps = false;

    protected $fillable = ['id_reservasi', 'kode_referal', 'kode_va', 'total_bayar', 'status_bayar', 'batas_bayar',
        'snap_token', 'metode_bayar',
        'total_idr', 'kurs_idr', 'eticket_sent_at'];

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }
}
