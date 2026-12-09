<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row each time a signed-in account starts an official download (web or app). */
class DownloadLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'movie_id', 'episode_id', 'item', 'kind', 'ip'];
}
