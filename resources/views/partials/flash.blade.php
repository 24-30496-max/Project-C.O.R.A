@if (session('status'))
    <div class="flash flash-ok" role="status" data-flash>
        <span>{{ session('status') }}</span>
        <button type="button" class="flash-close" data-flash-close aria-label="Dismiss notification">&times;</button>
    </div>
@endif
@if (session('error'))
    <div class="flash flash-error" role="alert" data-flash>
        <span>{{ session('error') }}</span>
        <button type="button" class="flash-close" data-flash-close aria-label="Dismiss notification">&times;</button>
    </div>
@endif
