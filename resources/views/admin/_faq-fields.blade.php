<div class="field">
    <label for="q-{{ $suffix }}">Question</label>
    <input id="q-{{ $suffix }}" type="text" name="question" value="{{ old('question', $faq->question) }}" required maxlength="255">
</div>
<div class="field">
    <label for="a-{{ $suffix }}">Answer</label>
    <textarea id="a-{{ $suffix }}" name="answer" rows="4" required maxlength="3000">{{ old('answer', $faq->answer) }}</textarea>
</div>
<div class="field">
    <label for="o-{{ $suffix }}">Order number</label>
    <input id="o-{{ $suffix }}" type="number" name="sort_order" value="{{ old('sort_order', $faq->sort_order) }}" required min="0" max="999">
</div>
<input type="hidden" name="is_published" value="0">
<div class="check mt-2"><input id="p-{{ $suffix }}" type="checkbox" name="is_published" value="1" @checked(old('is_published', $faq->is_published))><label for="p-{{ $suffix }}">Visible on the public site</label></div>
@if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
