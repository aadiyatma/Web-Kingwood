<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Harga & total kini dalam SEN ringgit (pembayaran.total_bayar, kamar.harga_per_malam).
 * Midtrans hanya menerima rupiah, jadi nilai rupiah yang benar-benar ditagih disimpan di total_idr beserta kursnya.
 * eticket_sent_at = kapan e-ticket terkirim.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $t) {
            $t->unsignedBigInteger('total_idr')->nullable();
            $t->decimal('kurs_idr', 12, 2)->nullable();
            $t->dateTime('eticket_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $t) {
            $t->dropColumn(['total_idr', 'kurs_idr', 'eticket_sent_at']);
        });
    }
};
