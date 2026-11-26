<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function index(): View
    {
        $testimonials = Cache::remember('testimonials.approved', 600, fn () => Testimonial::where('status', 'approved')
            ->orderBy('is_sample')->latest()->limit(6)->get());

        return view('public.testimonials', compact('testimonials'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role_title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:600'],
            'consent_given' => ['accepted'],
        ], ['consent_given.accepted' => 'Please confirm you agree to have your words shown on the site.']);

        $testimonial = new Testimonial($data);
        $testimonial->user_id = $request->user()->id;
        $testimonial->consent_given = true;
        $testimonial->status = 'pending';
        $testimonial->is_sample = false;
        $testimonial->save();

        ActivityLog::record('testimonial.submit', 'Testimonial submitted for review');

        return redirect()->route('testimonials')->with('status', 'Thank you. An Owner/Admin will review your testimonial before it appears.');
    }
}
