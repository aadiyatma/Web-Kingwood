<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema mengikuti ERD (User, Kamar, Tamu, Reservasi, Pembayaran) — sama dengan database/kingwood.sql versi lama.
 * Kolom tambahan teknis di luar ERD: reservasi.jumlah_tamu, reservasi.permintaan_khusus, pembayaran.batas_bayar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user', function (Blueprint $t) {
            $t->increments('id_user');
            $t->string('username', 50)->unique();
            $t->string('password', 255);
            $t->string('nama_lengkap', 100);
            $t->enum('role', ['Resepsionis', 'Manajer'])->default('Resepsionis');
        });

        // satu baris = satu kamar fisik; tags_fasilitas dipakai Content-Based Filtering
        Schema::create('kamar', function (Blueprint $t) {
            $t->increments('id_kamar');
            $t->string('nama_kamar', 80)->index();
            $t->integer('harga_per_malam');   // dalam SEN ringgit (16000 = RM 160.00)
            $t->string('tags_fasilitas', 255)->nullable();
            $t->enum('status_kamar', ['Tersedia', 'Dipesan'])->default('Tersedia');
            $t->integer('nomor_kamar')->unique();
        });

        Schema::create('tamu', function (Blueprint $t) {
            $t->increments('id_tamu');
            $t->string('nama_lengkap', 100);
            $t->string('email', 100)->index();
            $t->string('no_hp', 20);
        });

        Schema::create('reservasi', function (Blueprint $t) {
            $t->increments('id_reservasi');
            $t->unsignedInteger('id_tamu');
            $t->unsignedInteger('id_kamar');
            $t->date('tgl_checkin')->index();
            $t->date('tgl_checkout')->index();
            $t->enum('status_reservasi', ['Pending', 'Sukses', 'Batal'])->default('Pending')->index();
            $t->unsignedTinyInteger('jumlah_tamu')->default(1);
            $t->string('permintaan_khusus', 255)->nullable();

            $t->foreign('id_tamu')->references('id_tamu')->on('tamu');
            $t->foreign('id_kamar')->references('id_kamar')->on('kamar');
        });

        // beberapa baris boleh berbagi satu kode_va bila tamu memesan beberapa kamar sekaligus
        Schema::create('pembayaran', function (Blueprint $t) {
            $t->increments('id_pembayaran');
            $t->unsignedInteger('id_reservasi');
            $t->string('kode_referal', 30)->nullable();
            $t->string('kode_va', 20)->nullable()->index();
            $t->integer('total_bayar');   // dalam SEN ringgit, sudah termasuk diskon & pajak
            $t->enum('status_bayar', ['Lunas', 'Belum Lunas'])->default('Belum Lunas');
            $t->dateTime('batas_bayar')->nullable();

            $t->foreign('id_reservasi')->references('id_reservasi')->on('reservasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('reservasi');
        Schema::dropIfExists('tamu');
        Schema::dropIfExists('kamar');
        Schema::dropIfExists('user');
    }
};
