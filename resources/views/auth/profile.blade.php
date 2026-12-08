@extends(auth()->user()->canUseDashboard() ? 'layouts.app' : 'layouts.site')
@section('title', 'Profile & Preferences')

@section('content')
<div class="@if (! auth()->user()->canUseDashboard()) container section @endif">
    <div class="page-head">
        <div>
            <p class="profile-eyebrow">My Account / Personal Settings</p>
            <h1>Profile &amp; Preferences</h1>
            <p>Manage your account, dashboard defaults, and personal alert delivery.</p>
        </div>
    </div>

    <div class="profile-grid">
        <div class="profile-col">
            {{-- Card 1: Account Details --}}
            <form class="form-card" method="post" action="{{ route('profile.update') }}" novalidate>
                @csrf @method('PUT')
                <h2>Account Details</h2>
                <p class="muted mt-1">Your details and greenhouse access level.</p>
                <div class="cluster mt-2">
                    <span class="chip">{{ $user->roleLabel() }}</span>
                    @if ($user->hasVerifiedEmail())
                        <span class="chip chip-ok">Email verified</span>
                    @else
                        <span class="chip chip-warn">Email not verified</span>
                    @endif
                    @if ($user->canUseDashboard())
                        <span class="chip chip-ok">Dashboard access approved</span>
                    @else
                        <span class="chip chip-warn">Waiting for owner approval</span>
                    @endif
                </div>
                <div class="profile-fields-2 mt-2">
                    @include('partials.field', ['name' => 'name', 'label' => 'Full name', 'value' => old('name', $user->name), 'required' => true, 'max' => 120])
                    @include('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => old('email', $user->email), 'required' => true, 'max' => 255, 'hint' => 'Changing it means you must verify the new address.'])
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit">Save details</button></div>
            </form>

            {{-- Card 2: Update Password --}}
            <form class="form-card" method="post" action="{{ route('profile.password') }}" data-password-form novalidate>
                @csrf @method('PUT')
                <h2>Update Password</h2>
                <p class="muted mt-1">Use a unique password for your Project C.O.R.A. account.</p>
                <p class="profile-step">Step 01 · Enter your passwords</p>
                <div>
                    @include('partials.field', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'auto' => 'new-password', 'required' => true])
                    <p class="error" data-ajax-error="current_password" hidden></p>
                    @include('partials.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'auto' => 'new-password', 'required' => true, 'hint' => 'At least 8 characters, with letters and numbers.'])
                    <p class="error" data-ajax-error="password" hidden></p>
                    @include('partials.field', ['name' => 'password_confirmation', 'label' => 'Repeat new password', 'type' => 'password', 'auto' => 'new-password', 'required' => true])
                    <p class="error" data-ajax-error="password_confirmation" hidden></p>
                </div>
                <p class="error mt-1" data-ajax-error="password_otp" hidden></p>
                @if (session('password_otp_required') || $errors->has('password_otp'))
                    <div class="field mt-2">
                        <label for="password_otp">6-digit verification code</label>
                        <input id="password_otp" name="password_otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" @error('password_otp') aria-invalid="true" @enderror>
                        <p class="hint">Enter the code sent to your verified email or registered SMS number. It expires in 10 minutes.</p>
                        @error('password_otp')<p class="error">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="form-actions"><button class="btn btn-primary" type="submit" data-password-submit>{{ session('password_otp_required') || $errors->has('password_otp') ? 'Verify code and change password' : 'Send verification code' }}</button></div>
            </form>
        </div>

        <div class="profile-col">
            {{-- Card 1 (Top-Right): Preferences --}}
            <form class="form-card" method="post" action="{{ route('profile.preferences') }}" novalidate>
                @csrf @method('PUT')
                <h2>Preferences</h2>
                <p class="muted mt-1">Choose your dashboard display preferences.</p>
                <div class="field mt-2">
                    <label for="temp_unit">Temperature unit</label>
                    <select id="temp_unit" name="temp_unit">
                        <option value="c" @selected(old('temp_unit', $user->pref('temp_unit', 'c')) === 'c')>Celsius (°C)</option>
                        <option value="f" @selected(old('temp_unit', $user->pref('temp_unit', 'c')) === 'f')>Fahrenheit (°F)</option>
                    </select>
                </div>
                <div class="form-actions"><button class="btn btn-primary" type="submit">Save preferences</button></div>
            </form>

            {{-- Card 2 (Bottom-Right): Personal SMS Alerts --}}
            <div class="form-card">
                <form id="sms-settings-form" method="post" action="{{ route('profile.sms') }}" novalidate>
                    @csrf @method('PUT')
                    <h2>Personal SMS Alerts</h2>
                    <p class="muted mt-1">Verify a mobile number and opt in to receive greenhouse alerts.</p>
                    <div class="mt-2">
                        @include('partials.field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'text', 'value' => old('phone', $user->phone ? '+'.$user->phone : ''), 'auto' => 'tel', 'max' => 20, 'hint' => 'Philippine number, for example 0917 123 4567 or +639959652020.'])
                    </div>
                    <input type="hidden" name="sms_alerts" value="0">
                    <div class="check mt-2"><input id="sms_alerts" type="checkbox" name="sms_alerts" value="1" @checked(old('sms_alerts', $user->sms_alerts))><label for="sms_alerts">Send me SMS alerts</label></div>
                    @unless ($user->canUseDashboard())<p class="hint mt-1">Alerts are sent only to people whose dashboard access has been approved.</p>@endunless
                    <div class="profile-sms-actions">
                        <button class="btn" type="submit" form="sms-test-form">Send a test message</button>
                        <button class="btn btn-primary" type="submit">Save SMS settings</button>
                    </div>
                </form>
                <form id="sms-test-form" method="post" action="{{ route('profile.sms.test') }}" hidden>@csrf</form>
            </div>
        </div>
    </div>
</div>

<dialog id="password-otp-dialog" class="otp-dialog" aria-labelledby="password-otp-title">
    <form class="otp-dialog-body" data-otp-modal-form novalidate>
        <p class="profile-eyebrow">Step 02 · Verify Your Email</p>
        <h2 id="password-otp-title">Verify Password Change</h2>
        <p class="muted mt-1" data-otp-channel-msg>Enter the 6-digit verification code we sent you. It expires in 10 minutes.</p>
        <div class="field mt-2">
            <label for="modal_password_otp">6-digit verification code</label>
            <input id="modal_password_otp" name="modal_password_otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required>
            <p class="error" data-otp-modal-error hidden></p>
        </div>
        <div class="otp-dialog-actions">
            <button class="btn" type="button" data-otp-cancel>Cancel</button>
            <button class="btn btn-primary" type="submit" data-otp-confirm>Confirm &amp; Update Password</button>
        </div>
    </form>
</dialog>
@endsection
