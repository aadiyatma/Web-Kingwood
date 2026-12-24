<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Akun staf hotel (tabel `user` sesuai ERD). Role: Resepsionis / Manajer. */
class Staff extends Model
{
    protected $table = 'user';
    protected $primaryKey = 'id_user';
    public $timestamps = false;

    protected $fillable = ['username', 'password', 'nama_lengkap', 'role'];
    protected $hidden = ['password'];
}
