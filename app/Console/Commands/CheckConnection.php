<?php

namespace App\Console\Commands;

use App\Services\AlertService;
use Illuminate\Console\Command;

class CheckConnection extends Command
{
    protected $signature = 'greenhouse:check-connection';

    protected $description = 'Raise an alert (and SMS) if the greenhouse controller has stopped reporting';

    public function handle(AlertService $alerts): int
    {
        $this->info($alerts->checkConnection() ? 'Controller is silent: alert raised.' : 'Nothing to raise.');

        return self::SUCCESS;
    }
}
