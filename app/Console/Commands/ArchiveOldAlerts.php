<?php

namespace App\Console\Commands;

use App\Models\Alert;
use Illuminate\Console\Command;

class ArchiveOldAlerts extends Command
{
    protected $signature = 'alerts:archive-old {--days=30 : Age in days before a resolved alert is archived}';

    protected $description = 'Archive resolved alerts older than the configured age';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) $this->option('days'));
        $count = 0;

        Alert::query()
            ->whereNull('archived_at')
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(200, function ($alerts) use (&$count): void {
                foreach ($alerts as $alert) {
                    $alert->archive();
                    $count++;
                }
            });

        $this->info("Archived {$count} alert(s).");

        return self::SUCCESS;
    }
}
