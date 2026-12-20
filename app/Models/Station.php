<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Station extends Model
{
    use HasUuids;

    protected $primaryKey = 'station_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'operator_id',
        'verified_by_admin_id',
        'candidate_site_id',
        'name',
        'station_type',
        'address',
        'opening_hours',
        'supports_booking',
        'queue_capacity',
        'verification_status',
    ];

    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
            'supports_booking' => 'boolean',
        ];
    }

    public function scopeWithCoordinates(Builder $query): Builder
    {
        return $query->selectRaw('stations.*, ST_Y(location::geometry) AS latitude, ST_X(location::geometry) AS longitude');
    }

    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id', 'user_id');
    }

    public function verifiedByAdmin()
    {
        return $this->belongsTo(User::class, 'verified_by_admin_id', 'user_id');
    }

    public function candidateSite()
    {
        return $this->belongsTo(GisCandidateSite::class, 'candidate_site_id', 'site_id');
    }

    public function chargerPumps()
    {
        return $this->hasMany(ChargerPump::class, 'station_id', 'station_id');
    }

    public function services()
    {
        return $this->hasMany(StationService::class, 'station_id', 'station_id');
    }

    public function queueStatuses()
    {
        return $this->hasMany(QueueStatus::class, 'station_id', 'station_id');
    }

    public function latestQueueStatus()
    {
        return $this->hasOne(QueueStatus::class, 'station_id', 'station_id')->latest('observed_at');
    }

    public function bookingTokens()
    {
        return $this->hasMany(BookingToken::class, 'station_id', 'station_id');
    }

    public function feedbacks()
    {
        return $this->hasMany(Feedback::class, 'station_id', 'station_id');
    }
}
