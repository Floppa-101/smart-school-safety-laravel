<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    protected $table = 'rooms';
    protected $primaryKey = 'room_id';
    public $timestamps = false;

    protected $fillable = [
        'floor_id',
        'room_code',
        'room_name',
        'room_type',
        'map_position_x',
        'map_position_y',
        'width',
        'height',
        'is_exit',
        'is_assembly_point',
    ];

    protected $casts = [
        'is_exit' => 'integer',
        'is_assembly_point' => 'integer',
    ];

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class, 'floor_id', 'floor_id');
    }

    public function sensor(): HasOne
    {
        return $this->hasOne(Sensor::class, 'room_id', 'room_id');
    }
}
