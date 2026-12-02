<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AdblockTutorial;

/** Public settings the mobile app reads on start (no login needed). */
class AppConfigController extends Controller
{
    public function show()
    {
        return response()->json([
            'adblock_tutorial' => AdblockTutorial::get(),
        ]);
    }
}
