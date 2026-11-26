@if (session('status'))
    <div class="flash" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="flash flash-error" role="alert">{{ session('error') }}</div>
@endif
