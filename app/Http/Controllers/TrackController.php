<?php

namespace App\Http\Controllers;

use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TrackController extends Controller
{
    /** Receives time-on-page from the browser when a page is left (navigator.sendBeacon). */
    public function duration(Request $request): Response
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'seconds' => ['required', 'integer', 'min:0'],
        ]);

        PageView::where('view_token', $data['token'])
            ->whereNull('duration_seconds')
            ->update(['duration_seconds' => min((int) $data['seconds'], 1800)]);

        return response()->noContent();
    }
}
