<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Faq;
use App\Models\Testimonial;
use App\Services\ContentCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function index(): View
    {
        return view('admin.faq-testimonials', [
            'faqs' => Faq::orderBy('sort_order')->get(),
            'testimonials' => Testimonial::orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")->latest()->get(),
        ]);
    }

    /** Owner adds a real quote that the person agreed to share (permission must be confirmed). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'author_email' => ['nullable', 'email', 'max:190'],
            'role_title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:600'],
            'consent_given' => ['accepted'],
        ], ['consent_given.accepted' => 'Confirm that this person gave permission to publish their words.']);

        $testimonial = new Testimonial($data);
        $testimonial->consent_given = true;
        $testimonial->is_approved = true;
        $testimonial->status = 'approved';
        $testimonial->is_sample = false;
        $testimonial->save();

        ContentCache::flush();
        ActivityLog::record('testimonial.create', "Added testimonial from {$testimonial->name}");

        return back()->with('status', 'Testimonial published.');
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);

        if ($data['status'] === 'approved' && ! $testimonial->is_sample && ! $testimonial->consent_given) {
            return back()->with('error', 'This testimonial has no recorded permission, so it cannot be approved.');
        }

        $testimonial->status = $data['status'];
        $testimonial->is_approved = $data['status'] === 'approved';
        $testimonial->save();

        ContentCache::flush();
        ActivityLog::record('testimonial.'.$data['status'], "Testimonial from {$testimonial->name} {$data['status']}");

        return back()->with('status', 'Testimonial '.$data['status'].'.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        ContentCache::flush();
        ActivityLog::record('testimonial.delete', 'Deleted a testimonial');

        return back()->with('status', 'Testimonial deleted.');
    }
}
