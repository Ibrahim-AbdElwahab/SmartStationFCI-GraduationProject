<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class QueueStatus extends Model
{
    use HasUuids;

    protected $primaryKey = 'queue_status_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    // Keep microseconds when saving (default format drops them, which made same-second updates tie).
    protected $dateFormat = 'Y-m-d H:i:s.uP';

    protected $fillable = [
        'station_id',
        'reported_by_user_id',
        'queue_category',
        'estimated_wait_mins',
        'source_type',
        'observed_at',
    ];

    protected function casts(): array
    {
        return [
            'observed_at' => 'datetime',
        ];
    }

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id', 'station_id');
    }

    public function reportedBy()
    {
        return $this->belongsTo(User::class, 'reported_by_user_id', 'user_id');
    }
}
