<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/** System documentation pages: About, How it works, Features, Version notes, Screenshots. */
class DocsController extends Controller
{
    public function about(): View
    {
        return view('public.docs.about');
    }

    public function howItWorks(): View
    {
        return view('public.docs.how-it-works');
    }

    public function features(): View
    {
        return view('public.docs.features');
    }

    public function versionNotes(): View
    {
        return view('public.docs.version-notes');
    }

    /** Screenshots are real images dropped into public/img/screenshots with a manifest.json of captions. */
    public function screenshots(): View
    {
        $manifest = public_path('img/screenshots/manifest.json');
        $shots = [];

        if (File::exists($manifest)) {
            foreach ((array) json_decode(File::get($manifest), true) as $item) {
                if (isset($item['file'], $item['caption'], $item['alt']) && File::exists(public_path('img/screenshots/'.basename($item['file'])))) {
                    $shots[] = [
                        'src' => asset('img/screenshots/'.basename($item['file'])),
                        'caption' => $item['caption'],
                        'alt' => $item['alt'],
                    ];
                }
            }
        }

        return view('public.docs.screenshots', compact('shots'));
    }
}
