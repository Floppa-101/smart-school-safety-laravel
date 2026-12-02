<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentLocation extends Model
{
    protected $table = 'incident_locations';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = ['incident_id', 'room_id', 'map_x', 'map_y', 'zone_status'];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'incident_id', 'incident_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id', 'room_id');
    }
}
