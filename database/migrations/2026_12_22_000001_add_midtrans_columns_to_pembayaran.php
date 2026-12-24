<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kolom pendukung Midtrans: token Snap (dipakai ulang) dan metode bayar yang dipilih tamu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $t) {
            $t->string('snap_token', 100)->nullable();
            $t->string('metode_bayar', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $t) {
            $t->dropColumn(['snap_token', 'metode_bayar']);
        });
    }
};
