<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $emailChanged = $data['email'] !== $user->email;

        $user->fill($data);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        ActivityLog::record('profile.update', 'Profile details updated', [], $user);

        return back()->with('status', $emailChanged
            ? 'Profile saved. Verify your new email address with the link we sent.'
            : 'Profile saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers(), 'different:current_password'],
        ]);

        $request->user()->forceFill(['password' => $request->input('password')])->save();
        ActivityLog::record('profile.password', 'Password changed');

        return back()->with('status', 'Password changed.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'chart_range' => ['required', Rule::in(['6h', '24h', '7d'])],
            'temp_unit' => ['required', Rule::in(['c', 'f'])],
        ]);

        $request->user()->forceFill(['preferences' => $data])->save();

        return back()->with('status', 'Preferences saved.');
    }

    public function updateSms(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:20'],
            'sms_alerts' => ['nullable', 'boolean'],
        ]);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = SmsService::normalise($data['phone']);
            if (! $phone) {
                return back()->withErrors(['phone' => 'Enter a Philippine mobile number such as 0917 123 4567.'])->withInput();
            }
        }

        $wants = $request->boolean('sms_alerts');
        if ($wants && ! $phone) {
            return back()->withErrors(['phone' => 'Add a mobile number to receive SMS alerts.'])->withInput();
        }

        $request->user()->forceFill(['phone' => $phone, 'sms_alerts' => $wants])->save();
        ActivityLog::record('sms.settings', $wants ? 'Turned SMS alerts on' : 'Turned SMS alerts off');

        return back()->with('status', $wants ? 'SMS alerts are on for '.SmsService::mask($phone).'.' : 'SMS alert settings saved.');
    }

    public function testSms(Request $request, SmsService $sms): RedirectResponse
    {
        $user = $request->user();

        if (! $user->phone) {
            return back()->with('error', 'Save a mobile number first.');
        }
        if (! $sms->enabled()) {
            return back()->with('error', 'SMS sending is not switched on for this site yet. The owner needs to add the Semaphore settings.');
        }

        return $sms->sendTest($user)
            ? back()->with('status', 'Test message sent. It usually arrives within a few minutes.')
            : back()->with('error', 'The test message could not be sent. The owner can see the reason in the SMS log.');
    }
}
