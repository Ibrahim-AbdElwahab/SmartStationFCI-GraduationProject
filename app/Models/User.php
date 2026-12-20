<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasUuids, Notifiable;

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'password',
        'role',
        'account_status',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function operatedStations()
    {
        return $this->hasMany(Station::class, 'operator_id', 'user_id');
    }

    public function verifiedStations()
    {
        return $this->hasMany(Station::class, 'verified_by_admin_id', 'user_id');
    }

    public function bookingTokens()
    {
        return $this->hasMany(BookingToken::class, 'user_id', 'user_id');
    }

    public function feedbacks()
    {
        return $this->hasMany(Feedback::class, 'user_id', 'user_id');
    }

    public function feedbackResponses()
    {
        return $this->hasMany(FeedbackResponse::class, 'operator_id', 'user_id');
    }
}
