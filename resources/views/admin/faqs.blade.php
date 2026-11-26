@extends('layouts.app')
@section('title', 'Manage FAQ')

@section('content')
<div class="page-head"><h1>FAQ</h1><p>Questions are shown in the order of their number, lowest first.</p></div>

<div class="faq maxw-m">
@foreach ($faqs as $faq)
    <details>
        <summary>{{ $faq->question }} @unless ($faq->is_published)<span class="chip chip-mute">Hidden</span>@endunless</summary>
        <form class="answer" method="post" action="{{ route('admin.faqs.update', $faq) }}">
            @csrf @method('PUT')
            @include('admin._faq-fields', ['faq' => $faq, 'suffix' => $faq->id])
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Save</button></div>
        </form>
        <form class="answer" method="post" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm="Delete this question?">
            @csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Delete question</button>
        </form>
    </details>
@endforeach
</div>

<form class="form-card maxw-m mt-4" method="post" action="{{ route('admin.faqs.store') }}">
    @csrf
    <h2>Add a question</h2>
    @include('admin._faq-fields', ['faq' => new \App\Models\Faq(['sort_order' => ($faqs->max('sort_order') ?? 0) + 1, 'is_published' => true]), 'suffix' => 'new'])
    <div class="form-actions"><button class="btn btn-primary" type="submit">Add question</button></div>
</form>
@endsection
