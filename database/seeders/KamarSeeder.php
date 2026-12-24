<?php

namespace Database\Seeders;

use App\Models\Kamar;
use Illuminate\Database\Seeder;

/** Data awal 22 kamar. Harga per malam dalam SEN ringgit: 16000 = RM 160.00. */
class KamarSeeder extends Seeder
{
    public function run(): void
    {
        $tipe = [
            ['Standard Single',      16000,  'solo:5,pasangan:1,hemat:3,privat:2,meja-kerja,wifi,sarapan',                                        [101, 102, 103, 104, 105]],
            ['Deluxe King',          25000,  'solo:1,pasangan:5,keluarga:1,hemat:2,mewah:2,privat:2,king-bed,sudut-duduk,wifi,sarapan',           [201, 202, 203, 204, 205]],
            ['Family Suite',         40000, 'pasangan:2,keluarga:5,hemat:1,mewah:2,privat:2,alam:1,ruang-keluarga,twin-bed,wifi,sarapan',        [301, 302, 303]],
            ['Presidential Suite',   74000, 'pasangan:3,keluarga:2,mewah:5,privat:4,ruang-tamu,jendela-besar,wifi,sarapan',                      [401]],
            ['Backpacker Dorm',      9000,  'solo:4,hemat:5,kamar-bersama,tempat-tidur-susun,wifi',                                              [501, 502, 503, 504, 505, 506]],
            ['Private Resort Villa', 87000, 'pasangan:4,keluarga:3,mewah:4,privat:5,alam:5,kolam-pribadi,taman-tropis,wifi,sarapan',            [601, 602]],
        ];

        foreach ($tipe as [$nama, $harga, $tags, $nomor]) {
            foreach ($nomor as $no) {
                Kamar::updateOrCreate(
                    ['nomor_kamar' => $no],
                    ['nama_kamar' => $nama, 'harga_per_malam' => $harga, 'tags_fasilitas' => $tags, 'status_kamar' => 'Tersedia']
                );
            }
        }
    }
}
