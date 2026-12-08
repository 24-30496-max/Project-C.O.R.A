<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Faq;
use App\Models\Testimonial;
use App\Services\ContentCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(): View
    {
        return view('admin.faq-testimonials', [
            'faqs' => Faq::orderBy('sort_order')->get(),
            'testimonials' => Testimonial::orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $faq = new Faq($this->validated($request));
        $faq->save();

        ContentCache::flush();
        ActivityLog::record('faq.create', "Added FAQ: {$faq->question}");

        return back()->with('status', 'Question added.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->fill($this->validated($request))->save();

        ContentCache::flush();
        ActivityLog::record('faq.update', "Updated FAQ: {$faq->question}");

        return back()->with('status', 'Question saved.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        ContentCache::flush();
        ActivityLog::record('faq.delete', "Deleted FAQ: {$faq->question}");

        return back()->with('status', 'Question deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['required', 'integer', 'between:0,999'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
