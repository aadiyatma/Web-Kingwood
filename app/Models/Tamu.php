<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tamu extends Model
{
    protected $table = 'tamu';
    protected $primaryKey = 'id_tamu';
    public $timestamps = false;

    protected $fillable = ['nama_lengkap', 'email', 'no_hp'];

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_tamu', 'id_tamu');
    }
}
