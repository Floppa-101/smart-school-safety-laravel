<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UserResponse extends Model
{
    protected $table = 'user_responses';
    protected $primaryKey = 'response_id';
    public $timestamps = true;

    protected $fillable = ['incident_id', 'user_id', 'status', 'needs_help', 'help_details'];

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'incident_id', 'incident_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function location(): HasOne
    {
        return $this->hasOne(UserLocation::class, 'response_id', 'response_id');
    }
}
