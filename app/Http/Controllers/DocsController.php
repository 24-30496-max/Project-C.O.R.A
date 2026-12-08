<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/** System documentation pages: About, How it works, Features, Version notes. */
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
}
