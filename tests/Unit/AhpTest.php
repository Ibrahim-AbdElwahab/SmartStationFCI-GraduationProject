<?php

namespace Tests\Unit;

use App\Support\Ahp;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AhpTest extends TestCase
{
    public function test_perfectly_consistent_matrix_has_zero_cr_and_exact_weights(): void
    {
        $r = Ahp::analyse([[1, 2], [0.5, 1]]);

        $this->assertEqualsWithDelta(2 / 3, $r['weights'][0], 1e-9);
        $this->assertEqualsWithDelta(1 / 3, $r['weights'][1], 1e-9);
        $this->assertEqualsWithDelta(0.0, $r['cr'], 1e-9);
        $this->assertTrue($r['consistent']);
    }

    public function test_saaty_three_criteria_example(): void
    {
        $r = Ahp::analyse([[1, 3, 5], [1 / 3, 1, 3], [1 / 5, 1 / 3, 1]]);

        $this->assertEqualsWithDelta(0.6370, $r['weights'][0], 0.001);
        $this->assertEqualsWithDelta(0.2583, $r['weights'][1], 0.001);
        $this->assertEqualsWithDelta(0.1047, $r['weights'][2], 0.001);
        $this->assertEqualsWithDelta(3.0385, $r['lambda_max'], 0.001);
        $this->assertEqualsWithDelta(0.0332, $r['cr'], 0.001);
        $this->assertEqualsWithDelta(1.0, array_sum($r['weights']), 1e-9);
    }

    public function test_inconsistent_matrix_is_flagged(): void
    {
        // A > B (9x), B > C (9x) but C > A (9x): contradictory
        $r = Ahp::analyse([[1, 9, 1 / 9], [1 / 9, 1, 9], [9, 1 / 9, 1]]);

        $this->assertFalse($r['consistent']);
        $this->assertGreaterThan(0.1, $r['cr']);
    }

    public function test_invalid_matrices_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Ahp::analyse([[1, 2, 3], [0.5, 1]]);
    }

    public function test_non_positive_comparison_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Ahp::analyse([[1, 0], [0, 1]]);
    }

    public function test_ranking_orders_sites_by_weighted_score(): void
    {
        $scores = ['A' => [5, 1], 'B' => [1, 5], 'C' => [3, 3]];

        $this->assertSame(['A', 'C', 'B'], Ahp::rank($scores, [0.8, 0.2]));
        $this->assertSame(['B', 'C', 'A'], Ahp::rank($scores, [0.2, 0.8]));
    }

    public function test_sensitivity_detects_rank_changes(): void
    {
        $scores = ['A' => [5, 1], 'B' => [1, 5]];

        // near-equal weights: a 20% shift flips the order
        $flip = Ahp::sensitivity($scores, [0.51, 0.49], 20, 1);
        $this->assertTrue(collect($flip)->contains(fn ($r) => $r['top_stable'] === false));

        // dominant weight: the order is stable
        $stable = Ahp::sensitivity($scores, [0.9, 0.1], 20, 1);
        $this->assertTrue(collect($stable)->every(fn ($r) => $r['top_stable'] === true));
    }
}
