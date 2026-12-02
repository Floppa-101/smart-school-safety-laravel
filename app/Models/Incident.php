<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    protected $table = 'incidents';
    protected $primaryKey = 'incident_id';
    public $timestamps = false;

    protected $fillable = [
        'incident_code',
        'incident_type',
        'severity',
        'building_id',
        'floor_id',
        'room_id',
        'specific_location',
        'description',
        'status',
        'announced_by',
        'announced_at',
        'resolved_at',
        'report_count',
    ];

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'building_id', 'building_id');
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class, 'floor_id', 'floor_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id', 'room_id');
    }

    public function announcer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'announced_by', 'user_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(IncidentLocation::class, 'incident_id', 'incident_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(UserResponse::class, 'incident_id', 'incident_id');
    }
}
