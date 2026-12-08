<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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

    public function updatePassword(Request $request, SmsService $sms): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $hasOtp = filled($request->input('password_otp'));
        $rules = [
            'password_otp' => ['nullable', 'digits:6'],
        ];
        if (! $hasOtp) {
            $rules += [
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers(), 'different:current_password'],
            ];
        } else {
            $rules += [
                'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ];
        }
        $data = $request->validate($rules);

        $fail = function (string $message) use ($request): RedirectResponse|JsonResponse {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['password_otp' => [$message]],
                ], 422);
            }

            return back()->withErrors(['password_otp' => $message])->withInput();
        };

        $key = 'password-otp:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $fail('Too many verification attempts. Try again in '.RateLimiter::availableIn($key).' seconds.');
        }

        if (! filled($data['password_otp'] ?? null)) {
            if (RateLimiter::tooManyAttempts($key.':send', 3)) {
                return $fail('Too many verification messages requested. Try again in '.RateLimiter::availableIn($key.':send').' seconds.');
            }

            $otp = (string) random_int(100000, 999999);
            $channel = $this->sendPasswordOtp($user, $otp, $sms);
            if (! $channel) {
                return $fail('We could not send a verification code. Verify your email or add a registered SMS number first.');
            }

            RateLimiter::hit($key.':send', 600);
            $user->forceFill([
                'password_change_otp_hash' => Hash::make($otp),
                'password_change_otp_expires_at' => now()->addMinutes(10),
                'password_change_otp_sent_at' => now(),
            ])->save();

            $sentMsg = 'A 6-digit verification code was sent via '.$channel.'. Enter it below to finish changing your password.';
            if ($request->expectsJson()) {
                return response()->json([
                    'otp_required' => true,
                    'channel' => $channel,
                    'message' => $sentMsg,
                ]);
            }

            return back()->with('password_otp_required', true)->with('status', $sentMsg);
        }

        RateLimiter::hit($key, 600);
        if (! $user->password_change_otp_expires_at || $user->password_change_otp_expires_at->isPast()
            || ! Hash::check($data['password_otp'], (string) $user->password_change_otp_hash)) {
            return $fail('That verification code is invalid or expired. Request a new code and try again.');
        }

        $user->forceFill([
            'password' => $data['password'],
            'password_change_otp_hash' => null,
            'password_change_otp_expires_at' => null,
            'password_change_otp_sent_at' => null,
        ])->save();
        RateLimiter::clear($key);
        ActivityLog::record('profile.password', 'Password changed');

        if ($request->expectsJson()) {
            return response()->json([
                'updated' => true,
                'message' => 'Password changed.',
            ]);
        }

        return back()->with('status', 'Password changed.');
    }

    private function sendPasswordOtp(User $user, string $otp, SmsService $sms): ?string
    {
        $message = config('app.name', 'Project C.O.R.A.').': your password-change verification code is '.$otp.'. It expires in 10 minutes.';
        if ($user->hasVerifiedEmail()) {
            Mail::raw($message, function ($mail) use ($user): void {
                $mail->to($user->email)->subject('Password change verification code');
            });

            return 'your verified email';
        }

        if ($user->phone && $sms->enabled() && $sms->send($user->phone, $message, 'password_otp', $user->id)) {
            return 'your registered SMS number';
        }

        return null;
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'temp_unit' => ['required', Rule::in(['c', 'f'])],
        ]);

        $preferences = $request->user()->preferences ?? [];
        $preferences['temp_unit'] = $data['temp_unit'];
        $request->user()->forceFill(['preferences' => $preferences])->save();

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
            return back()->with('error', 'SMS sending is not switched on for this site yet. The owner needs to add the TextBee SMS settings.');
        }

        return $sms->sendTest($user)
            ? back()->with('status', 'Test message sent. It usually arrives within a few minutes.')
            : back()->with('error', 'The test message could not be sent. The owner can see the reason in the SMS log.');
    }
}
