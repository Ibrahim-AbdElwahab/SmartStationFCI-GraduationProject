<?php

namespace App\Console\Commands;

use App\Support\Ahp;
use Illuminate\Console\Command;
use InvalidArgumentException;

class AhpAnalysis extends Command
{
    protected $signature = 'gis:ahp {file=database/data/ahp_input.example.json : JSON with criteria, matrix and (optional) sites}
                            {--pct=20 : Weight perturbation for the sensitivity analysis (percent)}
                            {--top=3 : Size of the "top sites" group that must stay stable}';

    protected $description = 'AHP criteria weights, consistency ratio (CR) and weight-sensitivity analysis of the candidate sites';

    public function handle(): int
    {
        $path = base_path($this->argument('file'));
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $input = json_decode(file_get_contents($path), true);
        if (! is_array($input) || empty($input['criteria']) || empty($input['matrix'])) {
            $this->error('The JSON must contain "criteria" (names) and "matrix" (pairwise comparison matrix).');

            return self::FAILURE;
        }

        $criteria = $input['criteria'];
        try {
            $result = Ahp::analyse($input['matrix']);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (count($criteria) !== count($result['weights'])) {
            $this->error('The number of criteria must equal the size of the matrix.');

            return self::FAILURE;
        }

        $this->info('Criteria weights');
        $this->table(['Criterion', 'Weight', '%'], collect($criteria)->map(fn ($name, $i) => [
            $name, round($result['weights'][$i], 4), round($result['weights'][$i] * 100, 1).'%',
        ])->all());

        $this->line(sprintf('lambda_max = %.4f   CI = %.4f   CR = %.4f', $result['lambda_max'], $result['ci'], $result['cr']));
        $result['consistent']
            ? $this->info('CR < 0.10 → the pairwise comparisons are consistent.')
            : $this->warn('CR >= 0.10 → the comparisons are NOT consistent: revise the matrix.');

        if (empty($input['sites'])) {
            return self::SUCCESS;
        }

        $scores = array_map('array_values', $input['sites']);
        $weights = $result['weights'];
        $pct = (float) $this->option('pct');
        $top = (int) $this->option('top');

        $this->newLine();
        $this->info('Ranking with the AHP weights: '.implode(' > ', Ahp::rank($scores, $weights)));

        $rows = [];
        foreach (Ahp::sensitivity($scores, $weights, $pct, $top) as $r) {
            $rows[] = [$criteria[$r['criterion']], $r['change'], $r['moved'], $r['top_stable'] ? 'yes' : 'NO'];
        }
        $this->table(['Weight changed', 'By', 'Sites that changed rank', "Top {$top} unchanged"], $rows);

        return self::SUCCESS;
    }
}
