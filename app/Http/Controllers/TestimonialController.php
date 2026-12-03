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
            'author_name' => ['required', 'string', 'max:100'],
            'author_email' => ['required', 'email', 'max:150'],
            'author_role' => ['nullable', 'string', 'max:60'],
            'quote' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $testimonial = new Testimonial();
        $testimonial->user_id = $request->user()?->id;
        $testimonial->author_name = $data['author_name'];
        $testimonial->author_email = $data['author_email'];
        $testimonial->author_role = $data['author_role'] ?? null;
        $testimonial->name = $data['author_name'];
        $testimonial->role_title = $data['author_role'] ?? 'Visitor';
        $testimonial->body = $data['quote'];
        $testimonial->consent_given = true;
        $testimonial->is_approved = false;
        $testimonial->status = 'pending';
        $testimonial->is_sample = false;
        $testimonial->save();

        ActivityLog::record('testimonial.submit', 'Testimonial submitted for review');

        return redirect()->route('testimonials')->with('status', 'Thank you for sharing your experience! Your feedback is pending Owner review before it appears on the site.');
    }
}
