<?php

namespace App\Console\Commands;

use App\Models\Device;
use Illuminate\Console\Command;

class DeviceKey extends Command
{
    protected $signature = 'greenhouse:device-key {name=ESP32-S3 greenhouse controller : Device name}';

    protected $description = 'Register the ESP32-S3 controller and print its secret device key ONCE (only a hash is stored). Running it again rotates the key.';

    public function handle(): int
    {
        $name = (string) $this->argument('name');
        $key = bin2hex(random_bytes(24)); // 48 characters

        $device = Device::firstOrNew(['name' => $name, 'is_simulator' => false]);
        $device->api_key_hash = hash('sha256', $key);
        $device->save();

        $this->info("Device \"{$device->name}\" is registered.");
        $this->line('');
        $this->line('Device key (copy it into the firmware now; it cannot be shown again):');
        $this->line($key);
        $this->line('');
        $this->comment('Send it in the X-Device-Key header. Do not commit it to git or paste it in documents.');

        return self::SUCCESS;
    }
}
