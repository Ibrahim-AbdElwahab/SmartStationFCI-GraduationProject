<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GisCandidateSite extends Model
{
    use HasUuids;

    protected $table = 'gis_candidate_sites';

    protected $primaryKey = 'site_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'source_fid',
        'site_name',
        'station_type',
        'recommended_station_type',
        'corridor',
        'study_area',
        'latitude',
        'longitude',
        'ahp_suitability_score',
        'solar_irradiance',
        'land_score',
        'coverage_gap_rank',
        'analysis_date',
        'geom',
    ];

    protected $hidden = ['geom'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'ahp_suitability_score' => 'float',
        'solar_irradiance' => 'float',
        'land_score' => 'float',
        'coverage_gap_rank' => 'integer',
        'analysis_date' => 'date',
    ];

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class, 'candidate_site_id', 'site_id');
    }
}
