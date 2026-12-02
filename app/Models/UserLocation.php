<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLocation extends Model
{
    protected $table = 'user_locations';
    protected $primaryKey = 'location_id';
    public $timestamps = true;
    public const CREATED_AT = null;

    protected $fillable = [
        'response_id',
        'user_id',
        'incident_id',
        'building_id',
        'floor_id',
        'room_id',
        'location_note',
        'latitude',
        'longitude',
    ];

    public function response(): BelongsTo
    {
        return $this->belongsTo(UserResponse::class, 'response_id', 'response_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id', 'room_id');
    }
}
