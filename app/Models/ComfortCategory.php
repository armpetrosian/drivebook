<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ComfortCategory extends Model
{
    protected $fillable = ['name', 'description', 'level'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_comfort_category');
    }

    public function cars()
    {
        return $this->hasMany(Car::class);
    }
}
