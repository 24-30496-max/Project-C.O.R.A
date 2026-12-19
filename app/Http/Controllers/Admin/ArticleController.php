<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Services\ContentCache;
use App\Services\CoraAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $articles = Article::orderByDesc('created_at')
            ->select([
                'id', 'title', 'slug', 'category', 'summary', 'body',
                'reading_minutes', 'cover_image_path', 'cover_image_alt',
                'image', 'is_published', 'published_at',
            ])
            ->simplePaginate(20);

        $editing = null;
        if ($slug = $request->query('edit')) {
            $editing = $articles->getCollection()->firstWhere('slug', $slug)
                ?? Article::where('slug', $slug)->first();
        }

        $categories = collect([
            'Growing Guides',
            'Telemetry',
            'Project Updates',
            'SDG 2',
            'Greenhouse farming',
            'Irrigation',
            'Sensors',
        ])->merge(Article::query()->distinct()->pluck('category'))
          ->filter()
          ->unique()
          ->values();

        return view('admin.articles.index', [
            'articles' => $articles,
            'editing' => $editing,
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        return view('admin.articles.form', ['article' => new Article(['is_published' => true, 'reading_minutes' => 3])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $article = new Article($data);
        $article->slug = $this->uniqueSlug($data['title']);
        $article->author_id = $request->user()->id;
        $article->published_at = now();
        $this->storeCoverImage($request, $article);
        $article->save();

        ContentCache::flush();
        ActivityLog::record('article.create', "Created article: {$article->title}", ['article' => $article->id]);

        return redirect()->route('admin.articles.index')->with('status', 'Article published.');
    }

    public function edit(Article $article): View
    {
        return view('admin.articles.form', compact('article'));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $article->fill($this->validated($request));
        $this->storeCoverImage($request, $article);
        $article->save();

        ContentCache::flush();
        ActivityLog::record('article.update', "Updated article: {$article->title}", ['article' => $article->id]);

        return redirect()->route('admin.articles.index')->with('status', 'Article saved.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        ContentCache::flush();
        ActivityLog::record('article.delete', "Deleted article: {$article->title}");

        return redirect()->route('admin.articles.index')->with('status', 'Article deleted.');
    }

    public function draftFieldNote(Request $request, CoraAssistantService $assistant): JsonResponse
    {
        $validated = $request->validate([
            'topic' => ['nullable', 'string', 'max:120'],
            'date_range' => ['nullable', 'in:24h,7d,14d,30d'],
        ]);

        $draft = $assistant->draftFieldNote(
            $validated['topic'] ?? null,
            $validated['date_range'] ?? '7d'
        );

        return response()->json([
            'ok' => true,
            'draft' => $draft,
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:40'],
            'summary' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'min:50'],
            'reading_minutes' => ['required', 'integer', 'between:1,60'],
            'is_published' => ['nullable', 'boolean'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_image_alt' => ['nullable', 'string', 'max:255'],
        ]);
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }

    private function storeCoverImage(Request $request, Article $article): void
    {
        if ($request->boolean('remove_cover_image') && ! $request->hasFile('cover_image')) {
            if ($article->cover_image_path) {
                Storage::disk('public')->delete($article->cover_image_path);
            }
            $article->cover_image_path = null;
            $article->cover_image_alt = null;

            return;
        }

        if (! $request->hasFile('cover_image')) {
            return;
        }

        if ($article->cover_image_path) {
            Storage::disk('public')->delete($article->cover_image_path);
        }

        $article->cover_image_path = $request->file('cover_image')->store('articles', 'public');
        $article->cover_image_alt = $request->input('cover_image_alt');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'article';
        $slug = $base;
        $i = 2;
        while (Article::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
