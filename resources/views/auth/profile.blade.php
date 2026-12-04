@extends(auth()->user()->canUseDashboard() ? 'layouts.app' : 'layouts.site')
@section('title', 'Your profile')

@section('content')
<div class="@if (! auth()->user()->canUseDashboard()) container section @endif">
    <div class="page-head">
        <h1>Your profile</h1>
        <p>Signed in as <strong>{{ $user->email }}</strong> · <span class="chip">{{ $user->roleLabel() }}</span>
            @if ($user->canUseDashboard()) <span class="chip">Dashboard access approved</span>
            @else <span class="chip chip-warn">Waiting for owner approval</span> @endif
            @unless ($user->hasVerifiedEmail()) <span class="chip chip-warn">Email not verified</span> @endunless
        </p>
    </div>

    <div class="grid grid-2">
        <form class="form-card" method="post" action="{{ route('profile.update') }}" novalidate>
            @csrf @method('PUT')
            <h2>Details</h2>
            <div class="mt-2">
                @include('partials.field', ['name' => 'name', 'label' => 'Full name', 'value' => old('name', $user->name), 'required' => true, 'max' => 120])
                @include('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => old('email', $user->email), 'required' => true, 'max' => 255, 'hint' => 'Changing it means you must verify the new address.'])
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save details</button></div>
        </form>

        <form class="form-card" method="post" action="{{ route('profile.password') }}" novalidate>
            @csrf @method('PUT')
            <h2>Change password</h2>
            <div class="mt-2">
                @include('partials.field', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'auto' => 'current-password', 'required' => true])
                @include('partials.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'auto' => 'new-password', 'required' => true, 'hint' => 'At least 8 characters, with letters and numbers.'])
                @include('partials.field', ['name' => 'password_confirmation', 'label' => 'Repeat new password', 'type' => 'password', 'auto' => 'new-password', 'required' => true])
            </div>
            @if (session('password_otp_required') || $errors->has('password_otp'))
                <div class="field mt-2">
                    <label for="password_otp">6-digit verification code</label>
                    <input id="password_otp" name="password_otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" @error('password_otp') aria-invalid="true" @enderror>
                    <p class="hint">Enter the code sent to your verified email or registered SMS number. It expires in 10 minutes.</p>
                    @error('password_otp')<p class="error">{{ $message }}</p>@enderror
                </div>
            @endif
            <div class="form-actions"><button class="btn btn-primary" type="submit">{{ session('password_otp_required') || $errors->has('password_otp') ? 'Verify code and change password' : 'Send verification code' }}</button></div>
        </form>

        <form class="form-card" method="post" action="{{ route('profile.sms') }}" novalidate>
            @csrf @method('PUT')
            <h2>SMS alerts</h2>
            <p class="muted mt-1">SMS alerts go to the Farm Owner only. Farm Staff see alerts on the dashboard. The Owner gets a text when the greenhouse opens a new alert, such as high temperature or a low water tank, repeated up to the limit set on the Target ranges page (default 5). The number is used only for this.</p>
            <div class="mt-2">
                @include('partials.field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'text', 'value' => old('phone', $user->phone ? '+'.$user->phone : ''), 'auto' => 'tel', 'max' => 20, 'hint' => 'Philippine number, for example 0917 123 4567.'])
            </div>
            <input type="hidden" name="sms_alerts" value="0">
            <div class="check mt-2"><input id="sms_alerts" type="checkbox" name="sms_alerts" value="1" @checked(old('sms_alerts', $user->sms_alerts))><label for="sms_alerts">Send me SMS alerts</label></div>
            @unless ($user->canUseDashboard())<p class="hint mt-1">Alerts are sent only to people whose dashboard access has been approved.</p>@endunless
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save SMS settings</button></div>
        </form>
        @if ($user->phone)
        <form class="form-card" method="post" action="{{ route('profile.sms.test') }}">
            @csrf
            <h2>Test your number</h2>
            <p class="muted mt-1">Sends one message to the number you saved ({{ \App\Services\SmsService::mask($user->phone) }}). It needs a verified email address.</p>
            <div class="form-actions"><button class="btn" type="submit">Send a test message</button></div>
        </form>
        @endif

        <form class="form-card" method="post" action="{{ route('profile.preferences') }}" novalidate>
            @csrf @method('PUT')
            <h2>Preferences</h2>
            <div class="field">
                <label for="temp_unit">Temperature unit</label>
                <select id="temp_unit" name="temp_unit">
                    <option value="c" @selected(old('temp_unit', $user->pref('temp_unit', 'c')) === 'c')>Celsius (°C)</option>
                    <option value="f" @selected(old('temp_unit', $user->pref('temp_unit', 'c')) === 'f')>Fahrenheit (°F)</option>
                </select>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save preferences</button></div>
        </form>
    </div>
</div>
@endsection
