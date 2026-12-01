<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = ['name', 'description'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function comfortCategories(): BelongsToMany
    {
        return $this->belongsToMany(ComfortCategory::class, 'role_comfort_category');
    }
}
