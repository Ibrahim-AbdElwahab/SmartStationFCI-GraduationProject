<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StationService extends Model
{
    use HasUuids;

    protected $primaryKey = 'service_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'station_id',
        'service_type',
        'details',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
        ];
    }

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id', 'station_id');
    }
}
