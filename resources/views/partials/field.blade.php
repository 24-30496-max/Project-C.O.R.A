{{-- Usage: @include('partials.field', ['name'=>'email','label'=>'Email','type'=>'email','value'=>old('email'),'hint'=>null,'auto'=>'email','required'=>true]) --}}
@php($id = 'f-'.str_replace(['.', '[', ']'], '-', $name))
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    @if(($type ?? 'text') === 'password')
        <div class="password-field-wrap">
            <input id="{{ $id }}" name="{{ $name }}" type="password" value=""
                   @if (!empty($auto)) autocomplete="{{ $auto }}" @endif
                   @if (!empty($required)) required @endif
                   @if (!empty($max)) maxlength="{{ $max }}" @endif
                   @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-err" @elseif (!empty($hint)) aria-describedby="{{ $id }}-hint" @endif>
            <button type="button" class="password-toggle-btn" data-target="{{ $id }}" data-toggle-password="#{{ $id }}" aria-label="Show password" aria-pressed="false">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ $value ?? old($name) }}"
               @if (!empty($auto)) autocomplete="{{ $auto }}" @endif
               @if (!empty($required)) required @endif
               @if (!empty($max)) maxlength="{{ $max }}" @endif
               @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-err" @elseif (!empty($hint)) aria-describedby="{{ $id }}-hint" @endif>
    @endif
    @if (!empty($hint) && !$errors->has($name))<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="error" id="{{ $id }}-err">{{ $message }}</p>@enderror
</div>
