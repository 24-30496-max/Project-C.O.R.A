<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Services\ContentCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        return view('admin.articles.index', [
            'articles' => Article::orderByDesc('created_at')->select(['id', 'title', 'slug', 'category', 'is_published', 'published_at'])->simplePaginate(20),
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
        $article->fill($this->validated($request))->save();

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

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:40'],
            'summary' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'min:50'],
            'reading_minutes' => ['required', 'integer', 'between:1,60'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['is_published'] = $request->boolean('is_published');

        return $data;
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
