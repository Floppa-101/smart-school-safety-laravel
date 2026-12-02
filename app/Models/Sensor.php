<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sensor extends Model
{
    protected $table = 'sensors';
    protected $primaryKey = 'sensor_id';
    public $timestamps = false;

    protected $fillable = [
        'room_id',
        'device_id',
        'device_status',
        'last_seen_at',
        'fault_note',
        'offline_notified_at',
        'updated_at',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id', 'room_id');
    }
}
