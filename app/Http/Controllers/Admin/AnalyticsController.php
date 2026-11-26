<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\ErrorLog;
use App\Models\PageView;
use App\Models\User;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        $from = now()->subDays(13)->startOfDay();

        $daily = PageView::query()
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as views, COUNT(DISTINCT session_hash) as visitors')
            ->groupBy('d')->orderBy('d')->get()->keyBy('d');

        $series = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $from->copy()->addDays($i)->toDateString();
            $series[] = [
                'label' => $from->copy()->addDays($i)->format('M j'),
                'views' => (int) ($daily[$day]->views ?? 0),
                'visitors' => (int) ($daily[$day]->visitors ?? 0),
            ];
        }

        $since30 = now()->subDays(30);

        return view('admin.analytics', [
            'series' => $series,
            'summary' => [
                'views_today' => PageView::where('created_at', '>=', now()->startOfDay())->count(),
                'views_7d' => PageView::where('created_at', '>=', now()->subDays(7))->count(),
                'visitors_7d' => PageView::where('created_at', '>=', now()->subDays(7))->distinct()->count('session_hash'),
                'avg_seconds' => (int) round((float) PageView::where('created_at', '>=', $since30)->whereNotNull('duration_seconds')->avg('duration_seconds')),
                'members' => User::count(),
                'pending_users' => User::where('is_approved', false)->count(),
                'new_messages' => ContactMessage::where('status', 'new')->count(),
                'errors_7d' => ErrorLog::where('created_at', '>=', now()->subDays(7))->count(),
            ],
            'topPages' => PageView::query()
                ->where('created_at', '>=', $since30)
                ->selectRaw('path, COUNT(*) as views, AVG(duration_seconds) as avg_seconds')
                ->groupBy('path')->orderByDesc('views')->limit(10)->get(),
            'devices' => PageView::query()
                ->where('created_at', '>=', $since30)
                ->selectRaw('device_type, COUNT(*) as views')
                ->groupBy('device_type')->orderByDesc('views')->get(),
            'articles' => Article::query()
                ->withCount(['pageViews', 'comments'])
                ->orderByDesc('page_views_count')->limit(10)->get(),
        ]);
    }
}
