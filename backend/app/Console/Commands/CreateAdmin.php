<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Production bootstrap: create (or promote) the first administrator without demo
 * seeders. Prints a one-time random password; change it after first sign-in.
 */
class CreateAdmin extends Command
{
    protected $signature = 'trivcash:create-admin {email} {--name=Platform Admin}';

    protected $description = 'Create or promote an administrator account';

    public function handle(): int
    {
        $email = mb_strtolower((string) $this->argument('email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email.');

            return self::FAILURE;
        }
        $role = Role::where('name', 'admin')->first();
        if (! $role) {
            $this->error('Roles are missing. Run: php artisan db:seed --class=RolePermissionSeeder');

            return self::FAILURE;
        }

        $password = Str::password(20);
        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $user->name ?: (string) $this->option('name'), 'status' => 'active']);
        $user->password = $password;
        $user->email_verified_at ??= now();
        $user->save();
        $user->roles()->syncWithoutDetaching([$role->id]);

        $this->info("Admin ready: {$email}");
        $this->line("Temporary password: {$password}");
        $this->warn('Sign in at /admin/login and change this password immediately.');

        return self::SUCCESS;
    }
}
