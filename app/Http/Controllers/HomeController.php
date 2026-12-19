<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Device;
use App\Models\Faq;
use App\Models\PageView;
use App\Models\SensorReading;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $articles = Cache::remember('home.articles', 600, fn () => Article::published()
            ->orderByDesc('published_at')->limit(3)
            ->get(['id', 'title', 'slug', 'category', 'summary', 'reading_minutes', 'published_at', 'image', 'image_alt']));

        $faqs = Cache::remember('faqs.published', 600, fn () => Faq::where('is_published', true)->orderBy('sort_order')->get());

        $testimonials = Cache::remember('testimonials.approved', 600, fn () => Testimonial::where('status', 'approved')
            ->orderBy('is_sample')->latest()->limit(6)->get());

        return view('public.home', [
            'articles' => $articles,
            'faqs' => $faqs->take(3),
            'testimonials' => $testimonials->take(3),
            'snapshot' => $this->snapshot(),
            'personal' => auth()->check() ? $this->personalised(auth()->user()) : null,
        ]);
    }

    /** Read-only JSON for the public greenhouse snapshot widget (polled by public/js/home.js). */
    public function snapshotJson(): JsonResponse
    {
        return response()->json($this->snapshot())->header('Cache-Control', 'no-store');
    }

    /**
     * Sanitized public snapshot: only the six sensor values, the online flag and timestamps.
     * Never includes IP addresses, firmware, API key data, equipment controls or user data.
     * Falls back to a realistic demo baseline until a controller has reported.
     */
    private function snapshot(): array
    {
        $demo = [
            'temperature_c' => 24.0, 'humidity_pct' => 65.0, 'soil_moisture' => 58.0, 'soil_raw' => 1650,
            'light_lux' => 5200.0, 'water_distance_cm' => 8.5, 'gas_raw' => 910,
        ];

        $device = Device::current();
        $reading = $device ? SensorReading::where('device_id', $device->id)->latest('recorded_at')->first() : null;

        if (! $device || ! $reading) {
            return ['demo' => true, 'simulated' => false, 'online' => false, 'recorded_at' => null,
                'age_seconds' => null, 'offline_after' => (int) config('greenhouse.device_offline_after_seconds'), 'metrics' => $demo];
        }

        $metrics = [];
        foreach (SensorReading::METRICS as $key) {
            $val = $reading->{$key};
            if ($key === 'soil_moisture' && $val === null && $reading->soil_raw !== null) {
                $val = \App\Support\SensorConverter::soilPct($reading->soil_raw);
            }
            $metrics[$key] = $val ?? $demo[$key];
        }

        return [
            'demo' => false,
            'simulated' => (bool) $device->is_simulator,
            'online' => $device->isOnline(),
            'recorded_at' => $reading->recorded_at?->toIso8601String(),
            'age_seconds' => $reading->recorded_at ? max(0, (int) $reading->recorded_at->diffInSeconds(now(), true)) : null,
            'offline_after' => (int) config('greenhouse.device_offline_after_seconds'),
            'metrics' => $metrics,
        ];
    }

    /** Personalisation from browsing history: articles to continue and more from the categories the person reads. */
    private function personalised(User $user): array
    {
        $viewedIds = PageView::where('user_id', $user->id)
            ->whereNotNull('article_id')
            ->latest('created_at')->limit(40)
            ->pluck('article_id')->unique()->values();

        if ($viewedIds->isEmpty()) {
            return ['recent' => collect(), 'suggested' => collect()];
        }

        $recent = Article::published()->whereIn('id', $viewedIds->take(3))->get(['id', 'title', 'slug', 'category', 'reading_minutes']);

        $topCategory = Article::whereIn('id', $viewedIds)->pluck('category')->countBy()->sortDesc()->keys()->first();

        /** @var Collection $suggested */
        $suggested = Article::published()
            ->where('category', $topCategory)
            ->whereNotIn('id', $viewedIds)
            ->limit(2)->get(['id', 'title', 'slug', 'category', 'reading_minutes']);

        return ['recent' => $recent, 'suggested' => $suggested];
    }
}
