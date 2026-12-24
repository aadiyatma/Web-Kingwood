<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kamar extends Model
{
    protected $table = 'kamar';
    protected $primaryKey = 'id_kamar';
    public $timestamps = false;

    protected $fillable = ['nama_kamar', 'harga_per_malam', 'tags_fasilitas', 'status_kamar', 'nomor_kamar'];

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_kamar', 'id_kamar');
    }
}
