<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovieRequest extends Model
{
    protected $fillable = ['title', 'note', 'is_priority', 'user_id'];

    protected function casts(): array
    {
        return ['is_priority' => 'boolean'];
    }
}
