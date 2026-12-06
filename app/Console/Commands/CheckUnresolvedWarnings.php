<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Services\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CheckUnresolvedWarnings extends Command
{
    protected $signature = 'cora:check-unresolved-warnings';
    protected $description = 'Escalate unresolved greenhouse warnings to the Farm Owner by SMS';

    public function __construct(private SmsService $sms)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $minutes = max(1, (int) config('greenhouse.rules.warning_escalation_minutes', 5));

        Alert::open()
            ->whereIn('severity', ['warning', 'critical'])
            ->where('opened_at', '<=', now()->subMinutes($minutes))
            ->whereNull('sms_sent_at')
            ->each(function (Alert $alert) use ($minutes): void {
                $duration = $alert->opened_at->diffForHumans(now(), true);
                $message = Str::limit(sprintf(
                    '%s: unresolved %s (%s) for %s. Check the dashboard.',
                    config('greenhouse.name'), $alert->message, $alert->detail ?: $alert->code, $duration,
                ), 300, '');

                if ($this->sms->sendOwners($message, 'escalation', $alert->code)) {
                    $alert->forceFill(['sms_sent_at' => now()])->save();
                    $this->info("Escalated {$alert->code} after {$duration}.");
                }
            });

        return self::SUCCESS;
    }
}
