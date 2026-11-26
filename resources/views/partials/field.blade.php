{{-- Usage: @include('partials.field', ['name'=>'email','label'=>'Email','type'=>'email','value'=>old('email'),'hint'=>null,'auto'=>'email','required'=>true]) --}}
@php($id = 'f-'.str_replace(['.', '[', ']'], '-', $name))
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ ($type ?? 'text') === 'password' ? '' : ($value ?? old($name)) }}"
           @if (!empty($auto)) autocomplete="{{ $auto }}" @endif
           @if (!empty($required)) required @endif
           @if (!empty($max)) maxlength="{{ $max }}" @endif
           @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-err" @elseif (!empty($hint)) aria-describedby="{{ $id }}-hint" @endif>
    @if (!empty($hint) && !$errors->has($name))<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="error" id="{{ $id }}-err">{{ $message }}</p>@enderror
</div>
