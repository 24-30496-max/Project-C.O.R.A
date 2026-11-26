<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(): View
    {
        $faqs = Cache::remember('faqs.published', 600, fn () => Faq::where('is_published', true)->orderBy('sort_order')->get());

        return view('public.faq', compact('faqs'));
    }
}
