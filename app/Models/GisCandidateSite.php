<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GisCandidateSite extends Model
{
    use HasUuids;

    protected $primaryKey = 'site_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'site_name',
        'study_area',
        'recommended_station_type',
        'ahp_suitability_score',
        'solar_irradiance',
        'coverage_gap_rank',
        'analysis_date',
    ];

    protected function casts(): array
    {
        return [
            'ahp_suitability_score' => 'decimal:3',
            'solar_irradiance' => 'decimal:2',
            'analysis_date' => 'date',
        ];
    }

    public function stations()
    {
        return $this->hasMany(Station::class, 'candidate_site_id', 'site_id');
    }
}
