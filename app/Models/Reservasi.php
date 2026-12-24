<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservasi extends Model
{
    protected $table = 'reservasi';
    protected $primaryKey = 'id_reservasi';
    public $timestamps = false;

    // tgl_checkin / tgl_checkout sengaja dibiarkan string 'Y-m-d' (dibandingkan sebagai string di logika ketersediaan)
    protected $fillable = [
        'id_tamu', 'id_kamar', 'tgl_checkin', 'tgl_checkout',
        'status_reservasi', 'jumlah_tamu', 'permintaan_khusus',
    ];

    public function tamu(): BelongsTo
    {
        return $this->belongsTo(Tamu::class, 'id_tamu', 'id_tamu');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'id_kamar', 'id_kamar');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_reservasi', 'id_reservasi');
    }

    /** Baris pembayaran pertama (pembayaran awal; baris berikutnya = pelunasan check-out). */
    public function pembayaranUtama(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_reservasi', 'id_reservasi')->ofMany('id_pembayaran', 'min');
    }
}
