<?php

namespace App\Http\Controllers\Live;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class LiveController extends Controller
{
    /**
     * Public viewer page. The media URL stays relative so the player uses
     * the same host and scheme as the Galeri Sekolah website.
     */
    public function show(): View
    {
        return view('live.show', [
            'hlsPath' => '/__stream/hls/live/index.m3u8',
        ]);
    }

    /**
     * Temporary operator proof-of-concept using MediaMTX's built-in browser
     * publisher, embedded under the same Nginx origin.
     */
    public function operator(): View
    {
        return view('live.operator', [
            'publisherPath' => '/__stream/webrtc/live/publish',
        ]);
    }
}
