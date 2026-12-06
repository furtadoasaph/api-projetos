<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    protected $fillable = ['description'];

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class);
    }
}