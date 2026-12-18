<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:user
        {email : Admin email address}
        {password? : Password (prompted if omitted)}
        {--name=IT Admin : Display name}';

    protected $description = 'Create or update an admin user for /admin login.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $password = $this->argument('password') ?: $this->secret('Password');

        if (! $password || strlen($password) < 6) {
            $this->error('Password must be at least 6 characters.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $this->option('name'),
                'password' => $password,
            ],
        );

        $this->info("Admin user ready: {$user->email}");

        return self::SUCCESS;
    }
}
