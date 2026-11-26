@extends('layouts.app')
@section('title', 'Manage articles')

@section('content')
<div class="page-head cluster">
    <div><h1>Articles</h1><p>Write and edit the articles on the public site.</p></div>
    <a class="btn btn-primary" href="{{ route('admin.articles.create') }}">Write an article</a>
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>Title</th><th>Topic</th><th>Status</th><th>Published</th><th></th></tr></thead>
    <tbody>
    @forelse ($articles as $a)
        <tr>
            <td><a href="{{ route('articles.show', $a) }}">{{ $a->title }}</a></td>
            <td>{{ $a->category }}</td>
            <td><span class="chip @if ($a->is_published) chip-ok @else chip-mute @endif">{{ $a->is_published ? 'Published' : 'Draft' }}</span></td>
            <td class="nowrap">{{ $a->published_at?->format('M j, Y') ?? '–' }}</td>
            <td class="nowrap">
                <a class="btn btn-sm" href="{{ route('admin.articles.edit', $a) }}">Edit</a>
                <form class="inline" method="post" action="{{ route('admin.articles.destroy', $a) }}" data-confirm="Delete this article and its comments? This cannot be undone.">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5">No articles yet. Write the first one.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $articles->links() }}
@endsection
