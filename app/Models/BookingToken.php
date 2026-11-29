<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BookingToken extends Model
{
    use HasUuids;

    protected $primaryKey = 'booking_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'station_id',
        'unit_id',
        'booking_mode',
        'token_code',
        'slot_start_at',
        'slot_end_at',
        'issued_at',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'slot_start_at' => 'datetime',
            'slot_end_at' => 'datetime',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id', 'station_id');
    }

    public function unit()
    {
        return $this->belongsTo(ChargerPump::class, 'unit_id', 'unit_id');
    }
}
