<?php

namespace App\Services;

/**
 * CONTENT-BASED FILTERING
 * Setiap kamar punya vektor karakter yang dibaca dari kamar.tags_fasilitas (contoh 'solo:5,hemat:3,wifi'), 7 dimensi (nama tag internal tetap bahasa Indonesia):
 *   solo, pasangan, keluarga, hemat, mewah, privat, alam  (nilai 0-5)
 * Profil tamu dibentuk dari tujuan menginap yang dipilih (atau dari kamar yang pernah dilihat).
 * Skor = 65% cosine similarity + 20% kecocokan anggaran + 15% kecocokan kapasitas.
 */
class Recommender
{
    public const PURPOSE_TAGS = ['solo', 'pasangan', 'keluarga', 'hemat', 'mewah', 'privat', 'alam'];
    public const TRAIT_LABEL  = ['Perjalanan sendiri', 'Berdua', 'Keluarga', 'Hemat', 'Istimewa', 'Privat', 'Nuansa alam'];
    public const GOALS = [
        'solo' => 'Perjalanan sendiri', 'pasangan' => 'Berdua / pasangan', 'keluarga' => 'Liburan keluarga',
        'hemat' => 'Hemat anggaran', 'istimewa' => 'Pengalaman istimewa', 'privat' => 'Privat & tenang',
    ];

    public static function goalVector(string $g): array
    {
        return [
            'solo' => [5, 0, 0, 0, 0, 0, 0], 'pasangan' => [0, 5, 0, 0, 0, 0, 0], 'keluarga' => [0, 0, 5, 0, 0, 0, 0],
            'hemat' => [0, 0, 0, 5, 0, 0, 0], 'istimewa' => [0, 0, 0, 0, 5, 0, 0], 'privat' => [0, 0, 0, 0, 0, 5, 3],
        ][$g] ?? [0, 0, 0, 0, 0, 0, 0];
    }

    public static function traitsVec(array $t): array
    {
        $v = array_map('intval', explode(',', (string) $t['traits']));
        return array_pad(array_slice($v, 0, 7), 7, 0);
    }

    public static function cosine(array $a, array $b): float
    {
        $dot = $na = $nb = 0;
        foreach ($a as $i => $x) {
            $dot += $x * $b[$i];
            $na += $x * $x;
            $nb += $b[$i] * $b[$i];
        }
        return ($na && $nb) ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }

    public static function profileFromGoals(array $goals): ?array
    {
        $p = [0, 0, 0, 0, 0, 0, 0];
        $any = false;
        foreach ($goals as $g) {
            if (isset(self::GOALS[$g])) {
                $any = true;
                foreach (self::goalVector($g) as $i => $x) $p[$i] += $x;
            }
        }
        return $any ? $p : null;
    }

    public static function profileFromViewed(array $types, array $viewedIds): ?array
    {
        if (!$viewedIds) return null;
        $p = [0, 0, 0, 0, 0, 0, 0];
        $n = 0;
        foreach ($types as $t) {
            if (in_array((string) $t['id'], $viewedIds, true)) {
                foreach (self::traitsVec($t) as $i => $x) $p[$i] += $x;
                $n++;
            }
        }
        return $n ? $p : null;
    }

    /** Hasil: array of ['type'=>row, 'score'=>0-100, 'reason'=>'Berdua · Privat'] urut skor tertinggi. */
    public static function recommend(array $types, array $profile, int $budget = 0, int $guests = 0,
                                     ?string $exclude = null, int $limit = 3, bool $simple = false): array
    {
        $out = [];
        foreach ($types as $t) {
            if ($exclude !== null && (string) $t['id'] === $exclude) continue;
            $v = self::traitsVec($t);
            $cos = self::cosine($profile, $v);
            if ($simple) {
                $score = $cos;
            } else {
                $bud = ($budget <= 0 || $t['price'] <= $budget) ? 1.0 : max(0.0, 1 - ($t['price'] - $budget) / $budget);
                $cap = ($guests <= 0 || $t['capacity'] >= $guests) ? 1.0 : 0.0;
                $score = 0.65 * $cos + 0.20 * $bud + 0.15 * $cap;
            }
            $m = [];
            foreach ($v as $i => $x) $m[$i] = $x * $profile[$i];
            arsort($m);
            $why = [];
            foreach (array_slice($m, 0, 2, true) as $i => $x) {
                if ($x > 0) $why[] = self::TRAIT_LABEL[$i];
            }
            $out[] = ['type' => $t, 'score' => (int) round($score * 100), 'reason' => implode(' · ', $why)];
        }
        usort($out, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($out, 0, $limit);
    }
}
