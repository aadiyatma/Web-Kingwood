<?php

namespace App\Services;

use App\Models\Kamar;
use Illuminate\Support\Str;

/** Katalog tipe kamar: tabel `kamar` dikelompokkan per nama_kamar + teks tampilan dari config/katalog.php. */
class RoomCatalog
{
    /** Tag fasilitas di database -> label tampilan. */
    public const FACILITY = [
        'wifi' => 'Wi-Fi', 'sarapan' => 'Sarapan', 'meja-kerja' => 'Meja kerja', 'king-bed' => 'King bed',
        'sudut-duduk' => 'Sudut duduk', 'ruang-keluarga' => 'Ruang keluarga', 'twin-bed' => 'Twin bed',
        'ruang-tamu' => 'Ruang tamu', 'jendela-besar' => 'Jendela besar', 'kamar-bersama' => 'Kamar bersama',
        'tempat-tidur-susun' => 'Tempat tidur susun', 'kolam-pribadi' => 'Kolam pribadi', 'taman-tropis' => 'Taman tropis',
    ];

    private ?array $cache = null;

    public static function facilityLabel(string $tag): string
    {
        return self::FACILITY[$tag] ?? ucfirst(str_replace('-', ' ', $tag));
    }

    /** Memecah tags_fasilitas -> [vektor tujuan (7 nilai), daftar fasilitas] */
    public static function parseTags(?string $tags): array
    {
        $w = array_fill_keys(Recommender::PURPOSE_TAGS, 0);
        $fas = [];
        foreach (explode(',', (string) $tags) as $t) {
            $t = trim($t);
            if ($t === '') continue;
            if (str_contains($t, ':')) {
                [$k, $v] = explode(':', $t, 2);
                $k = strtolower(trim($k));
                if (isset($w[$k])) $w[$k] = max(0, min(5, (int) $v));
            } elseif (isset($w[strtolower($t)])) {
                $w[strtolower($t)] = 3;
            } else {
                $fas[] = $t;
            }
        }
        return [array_values($w), $fas];
    }

    public function types(): array
    {
        if ($this->cache !== null) return $this->cache;

        $by = Kamar::query()
            ->selectRaw('nama_kamar, MIN(harga_per_malam) as harga, MIN(tags_fasilitas) as tags, COUNT(*) as unit')
            ->groupBy('nama_kamar')->get()->keyBy('nama_kamar');
        $data = config('katalog', []);

        $out = [];
        foreach (array_unique(array_merge(array_keys($data), $by->keys()->all())) as $nama) {
            if (!$by->has($nama)) continue;
            $r = $by[$nama];
            $d = $data[$nama] ?? [];
            $slug = $d['slug'] ?? Str::slug($nama);
            [$vec, $fas] = self::parseTags($r->tags);
            $out[] = [
                'id' => $slug, 'slug' => $slug, 'name' => $nama, 'price' => (int) $r->harga, 'unit' => (int) $r->unit,
                'tags' => $r->tags, 'traits' => implode(',', $vec), 'fasilitas' => $fas,
                'capacity' => $d['capacity'] ?? 2, 'size_m2' => $d['size_m2'] ?? null, 'bed' => $d['bed'] ?? '',
                'tagline' => $d['tagline'] ?? '', 'description' => $d['description'] ?? '',
                'characteristics' => $d['characteristics'] ?? '',
                'suitable_for' => $d['suitable_for'] ?? '',
                'rec_label' => $d['rec_label'] ?? null, 'image' => $d['image'] ?? ($slug . '.jpg'),
            ];
        }
        return $this->cache = $out;
    }

    public function bySlug(string $slug): ?array
    {
        foreach ($this->types() as $t) {
            if ($t['slug'] === $slug) return $t;
        }
        return null;
    }

    /** id tipe = slug */
    public function byId($id): ?array
    {
        return $this->bySlug((string) $id);
    }

    /** URL gambar di public/img/rooms; otomatis mencari .jpg / .jpeg / .png / .webp */
    public function image(array $t): string
    {
        $base = pathinfo($t['image'], PATHINFO_FILENAME);
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (is_file(public_path('img/rooms/' . $base . '.' . $ext))) {
                return asset('img/rooms/' . $base . '.' . $ext);
            }
        }
        return asset('img/rooms/' . $t['image']);
    }
}
