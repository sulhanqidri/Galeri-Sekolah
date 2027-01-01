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
            // Prefer the adaptive master playlist. The legacy MediaMTX playlist
            // remains available as a fallback while ABR is unavailable.
            'hlsPath' => '/__stream/abr/master.m3u8',
            'hlsFallbackPath' => '/__stream/hls/live/index.m3u8',
        ]);
    }

    /**
     * Native browser publisher. Camera access is requested by the operator
     * after an explicit interaction in the page.
     */
    public function operator(): View
    {
        return view('live.operator');
    }
}
