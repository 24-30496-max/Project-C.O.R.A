<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeOwner extends Command
{
    protected $signature = 'greenhouse:make-owner {email : Email address for the Owner/Admin account} {name=Owner : Display name}';

    protected $description = 'Create (or promote) an Owner/Admin account. The password is typed in the terminal and never stored in a file.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $existing = User::where('email', $email)->first();

        if (! $existing) {
            $password = (string) $this->secret('Password (min 8 characters, letters and numbers)');
            $confirm = (string) $this->secret('Repeat password');

            if ($password !== $confirm) {
                $this->error('The passwords do not match.');

                return self::FAILURE;
            }

            $check = Validator::make(
                ['email' => $email, 'password' => $password],
                ['email' => ['required', 'email'], 'password' => [Password::min(8)->letters()->numbers()]],
            );
            if ($check->fails()) {
                foreach ($check->errors()->all() as $message) {
                    $this->error($message);
                }

                return self::FAILURE;
            }

            $existing = new User(['name' => (string) $this->argument('name'), 'email' => $email, 'password' => $password]);
        }

        $existing->role = User::ROLE_OWNER;
        $existing->is_approved = true;
        $existing->email_verified_at = $existing->email_verified_at ?? now();
        $existing->save();

        $this->info("{$existing->email} is now an approved Owner/Admin.");

        return self::SUCCESS;
    }
}
