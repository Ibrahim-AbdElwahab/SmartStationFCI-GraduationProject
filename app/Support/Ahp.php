<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Analytic Hierarchy Process helpers: criteria weights from a pairwise-comparison matrix,
 * consistency ratio (CR) and a simple weight-sensitivity ranking.
 */
class Ahp
{
    /** Saaty's random consistency index for matrices of size 1..10. */
    private const RANDOM_INDEX = [1 => 0.0, 2 => 0.0, 3 => 0.58, 4 => 0.90, 5 => 1.12, 6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49];

    /**
     * @param  array<int, array<int, float|int>>  $matrix  square pairwise-comparison matrix (Saaty 1-9 scale)
     * @return array{weights: float[], lambda_max: float, ci: float, cr: float, consistent: bool}
     */
    public static function analyse(array $matrix): array
    {
        $n = count($matrix);
        if ($n < 2 || $n > 10) {
            throw new InvalidArgumentException('The matrix must have between 2 and 10 criteria.');
        }

        foreach ($matrix as $i => $row) {
            if (count($row) !== $n) {
                throw new InvalidArgumentException('The matrix must be square.');
            }
            foreach ($row as $j => $value) {
                if (! is_numeric($value) || $value <= 0) {
                    throw new InvalidArgumentException("Invalid value at [$i][$j]: comparisons must be positive numbers.");
                }
            }
        }

        // principal eigenvector by power iteration
        $w = array_fill(0, $n, 1 / $n);
        for ($iter = 0; $iter < 1000; $iter++) {
            $next = [];
            for ($i = 0; $i < $n; $i++) {
                $next[$i] = 0.0;
                for ($j = 0; $j < $n; $j++) {
                    $next[$i] += $matrix[$i][$j] * $w[$j];
                }
            }
            $sum = array_sum($next);
            $next = array_map(fn ($v) => $v / $sum, $next);

            $delta = max(array_map(fn ($a, $b) => abs($a - $b), $next, $w));
            $w = $next;
            if ($delta < 1e-12) {
                break;
            }
        }

        // lambda_max = mean((A w)_i / w_i)
        $lambda = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $aw = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $aw += $matrix[$i][$j] * $w[$j];
            }
            $lambda += $aw / $w[$i];
        }
        $lambda /= $n;

        $ci = ($lambda - $n) / ($n - 1);
        $ri = self::RANDOM_INDEX[$n];
        $cr = $ri > 0 ? $ci / $ri : 0.0;

        return [
            'weights' => $w,
            'lambda_max' => $lambda,
            'ci' => $ci,
            'cr' => $cr,
            'consistent' => $cr < 0.1,
        ];
    }

    /**
     * Rank sites (best first) by the weighted sum of their criterion scores.
     *
     * @param  array<string, float[]>  $scores  site => [score per criterion, same order as $weights]
     * @param  float[]  $weights
     * @return string[] site names, best first
     */
    public static function rank(array $scores, array $weights): array
    {
        $totals = [];
        foreach ($scores as $site => $values) {
            $totals[$site] = 0.0;
            foreach ($weights as $i => $weight) {
                $totals[$site] += $weight * $values[$i];
            }
        }
        arsort($totals);

        return array_keys($totals);
    }

    /**
     * One-at-a-time sensitivity: multiply each criterion weight by (1 ± $pct/100), renormalise and re-rank.
     *
     * @param  array<string, float[]>  $scores
     * @param  float[]  $weights
     * @return array<int, array{criterion: int, change: string, ranking: string[], moved: int, top_stable: bool}>
     */
    public static function sensitivity(array $scores, array $weights, float $pct, int $top = 3): array
    {
        $base = self::rank($scores, $weights);
        $results = [];

        foreach (array_keys($weights) as $i) {
            foreach ([1 + $pct / 100, 1 - $pct / 100] as $factor) {
                $w = $weights;
                $w[$i] *= $factor;
                $sum = array_sum($w);
                $w = array_map(fn ($v) => $v / $sum, $w);

                $ranking = self::rank($scores, $w);

                $moved = 0;
                foreach ($ranking as $pos => $site) {
                    if ($base[$pos] !== $site) {
                        $moved++;
                    }
                }

                $results[] = [
                    'criterion' => $i,
                    'change' => ($factor > 1 ? '+' : '-').$pct.'%',
                    'ranking' => $ranking,
                    'moved' => $moved,
                    'top_stable' => array_slice($ranking, 0, $top) === array_slice($base, 0, $top),
                ];
            }
        }

        return $results;
    }
}
