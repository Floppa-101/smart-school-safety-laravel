<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    protected $table = 'buildings';
    protected $primaryKey = 'building_id';
    public $timestamps = false;

    protected $fillable = ['building_name', 'code', 'description'];

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class, 'building_id', 'building_id');
    }
}
