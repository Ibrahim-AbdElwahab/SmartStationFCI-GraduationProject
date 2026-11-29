<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ChargerPump extends Model
{
    use HasUuids;

    protected $primaryKey = 'unit_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'station_id',
        'unit_category',
        'connector_or_nozzle_type',
        'power_kw_or_pressure_bar',
        'availability_status',
    ];

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id', 'station_id');
    }

    public function bookingTokens()
    {
        return $this->hasMany(BookingToken::class, 'unit_id', 'unit_id');
    }
}
