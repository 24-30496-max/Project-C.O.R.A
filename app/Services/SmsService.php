<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\SmsLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * SMS Gateway client (TextBee).
 * - The API key is read from .env only. Full phone numbers are never logged (only a masked form).
 * - Sending never throws into the request: failures are written to sms_logs.
 * - Messages starting with "TEST" are skipped so test prefixes are not sent accidentally.
 */
class SmsService
{
    public function enabled(): bool
    {
        return (bool) config('services.textbee.enabled') && filled(config('services.textbee.key'));
    }

    /** Accepts 09171234567, +639171234567 or 639171234567. Returns 639171234567 or null. */
    public static function normalise(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        if (preg_match('/^09\d{9}$/', $digits)) {
            $digits = '63'.substr($digits, 1);
        }

        return preg_match('/^639\d{9}$/', $digits) ? $digits : null;
    }

    public static function mask(string $number): string
    {
        return substr($number, 0, 4).'****'.substr($number, -3);
    }

    /**
     * Sends the alert SMS to the Farm Owner only. Called while the alert is open: it stops after $maxRepeats
     * messages (alerts.sms_sent_count) and waits services.textbee.repeat_minutes between repeats.
     * The counter starts again with the next alert, because a resolved alert is never reopened.
     */
    public function notifyAlert(Alert $alert, int $maxRepeats = 5): int
    {
        if (! $this->enabled() || $alert->sms_sent_count >= $maxRepeats) {
            return 0;
        }

        if ($alert->sms_sent_count > 0) {
            $gap = (int) config('services.textbee.repeat_minutes');
            if ($gap > 0) {
                $recent = SmsLog::where('alert_code', $alert->code)->where('kind', 'alert')->where('status', 'sent')
                    ->where('created_at', '>=', max($alert->opened_at, now()->subMinutes($gap)))->exists();

                if ($recent) {
                    return 0;
                }
            }   
        }

        $text = $this->alertText($alert);
        $sent = 0;

        User::where('role', User::ROLE_OWNER)->where('sms_alerts', true)->where('is_approved', true)->whereNotNull('phone')->get()
            ->each(function (User $user) use ($alert, $text, &$sent) {
                if ($this->send($user->phone, $text, 'alert', $user->id, $alert->code)) {
                    $sent++;
                }
            });

        if ($sent) {
            $alert->increment('sms_sent_count');
            ActivityLog::record('sms.alert', "SMS sent to the owner ({$alert->sms_sent_count}/{$maxRepeats}): {$alert->message}", ['alert' => $alert->code]);
        }

        return $sent;
    }

    public function sendTest(User $user): bool
    {
        if (! $user->phone) {
            return false;
        }

        $ok = $this->send($user->phone, config('greenhouse.name').': SMS alerts are working for this number.', 'test', $user->id);
        ActivityLog::record('sms.test', $ok ? 'Sent a test SMS' : 'Test SMS failed', [], $user);

        return $ok;
    }

    public function send(string $number, string $message, string $kind = 'alert', ?int $userId = null, ?string $alertCode = null): bool
    {
        $masked = self::mask($number);
        $body = Str::limit($message, 300, '');

        $log = fn (string $status, ?string $providerId = null, ?string $error = null, ?string $providerResponse = null) => SmsLog::create([
            'user_id' => $userId,
            'alert_code' => $alertCode,
            'kind' => $kind,
            'number_masked' => $masked,
            'message' => $body,
            'status' => $status,
            'provider_id' => $providerId,
            'provider_response' => $providerResponse ? Str::limit($providerResponse, 1000, '') : null,
            'error' => $error ? Str::limit($error, 190, '') : null,
            'created_at' => now(),
        ]);

        if (! $this->enabled()) {
            $log('skipped', null, 'SMS is switched off or not configured', 'SMS is switched off or not configured');

            return false;
        }

        if (str_starts_with(strtoupper(ltrim($message)), 'TEST')) {
            $log('skipped', null, 'Skipped message starting with TEST', 'Skipped message starting with TEST');

            return false;
        }

        try {
            $base = rtrim((string) config('services.textbee.endpoint', 'https://api.textbee.dev/api/v1/gateway/send-sms'), '/');
            $deviceId = config('services.textbee.device_id');
            $url = filled($deviceId)
                ? preg_replace('#/send-sms$#', '', $base).'/devices/'.urlencode((string) $deviceId).'/send-sms'
                : $base;

            $recipient = str_starts_with($number, '+') ? $number : '+'.$number;

            $response = Http::withHeaders([
                'x-api-key' => (string) config('services.textbee.key'),
            ])->asJson()->connectTimeout(2)->timeout(4)->post($url, [
                'recipients' => [$recipient],
                'message' => $body,
            ]);

            if (! $response->successful()) {
                $log('failed', null, 'Gateway answered HTTP '.$response->status(), $response->body());

                return false;
            }

            $batchId = $response->json('data.smsBatchId');
            $log('sent', filled($batchId) ? (string) $batchId : null, null, $response->body());

            return true;
        } catch (Throwable $e) {
            // The exception text is not stored: it could contain the request URL or key.
            $log('failed', null, 'Could not reach the SMS gateway ('.class_basename($e).')', 'Exception: '.class_basename($e));

            return false;
        }
    }

    private function alertText(Alert $alert): string
    {
        $detail = $alert->detail ? ' '.$alert->detail.'.' : '';

        return Str::limit(config('greenhouse.name').': '.$alert->message.'.'.$detail.' Open the dashboard to check.', 300, '');
    }
}
