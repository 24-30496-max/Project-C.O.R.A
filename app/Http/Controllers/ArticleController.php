<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\PageView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->query('category');
        $search = trim((string) $request->query('q', ''));

        $articles = Article::published()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $w->where('title', 'like', $like)->orWhere('summary', 'like', $like);
            }))
            ->orderByDesc('published_at')
            ->select(['id', 'title', 'slug', 'category', 'summary', 'reading_minutes', 'published_at', 'image', 'image_alt', 'cover_image_path', 'cover_image_alt'])
            ->simplePaginate(9)
            ->withQueryString();

        $categories = Cache::remember('articles.categories', 600, fn () => Article::published()->distinct()->orderBy('category')->pluck('category'));

        return view('public.articles.index', compact('articles', 'categories', 'category', 'search'));
    }

    public function show(Article $article): View
    {
        abort_unless($article->is_published && $article->published_at?->lte(now()), 404);

        $comments = $article->comments()->where('is_visible', true)->with('user:id,name')->latest()->limit(50)->get();

        $liked = auth()->check() && $article->likedBy()->where('users.id', auth()->id())->exists();

        $related = Article::published()
            ->where('id', '!=', $article->id)
            ->where('category', $article->category)
            ->limit(2)->get(['id', 'title', 'slug', 'category', 'summary', 'reading_minutes', 'published_at', 'image', 'image_alt', 'cover_image_path', 'cover_image_alt']);

        $views = PageView::where('article_id', $article->id)->count();

        return view('public.articles.show', compact('article', 'comments', 'liked', 'related', 'views'));
    }

    public function like(Request $request, Article $article): RedirectResponse
    {
        $article->likedBy()->toggle([$request->user()->id => ['created_at' => now()]]);
        $article->forceFill(['likes_count' => $article->likedBy()->count()])->save();

        return redirect()->to(route('articles.show', $article).'#reactions');
    }

    public function comment(Request $request, Article $article): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:1000'],
        ], ['body.required' => 'Write a comment before posting.']);

        ArticleComment::create([
            'article_id' => $article->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        ActivityLog::record('article.comment', "Commented on “{$article->title}”");

        return redirect()->to(route('articles.show', $article).'#comments')->with('status', 'Comment posted.');
    }

    /** Counts a share (called by the share button's script). */
    public function share(Article $article): JsonResponse
    {
        $article->increment('shares_count');

        return response()->json(['ok' => true, 'shares' => $article->shares_count]);
    }
}
