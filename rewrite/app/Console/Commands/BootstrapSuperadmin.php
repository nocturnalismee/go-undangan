<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AuditTrail;
use App\UserRole;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:bootstrap-superadmin {--name=} {--email=}')]
#[Description('Create the first superadmin account')]
class BootstrapSuperadmin extends Command
{
    public function handle(): int
    {
        $bootstrap = DB::table('system_bootstraps')->where('key', 'superadmin')->first();

        if ($bootstrap === null) {
            $this->error('The database schema is not ready. Run the migrations first.');

            return self::FAILURE;
        }

        if ($bootstrap->completed_at !== null) {
            $this->error('A superadmin account already exists.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Full name')));
        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Email address'))));

        if ($name === '' || mb_strlen($name) > 255) {
            $this->error('Enter a name between 1 and 255 characters.');

            return self::FAILURE;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('An account already uses that email address.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimum 12 characters)');
        $passwordConfirmation = (string) $this->secret('Confirm password');

        if (mb_strlen($password) < 12 || ! hash_equals($password, $passwordConfirmation)) {
            $this->error('The password must be at least 12 characters and match its confirmation.');

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password): ?User {
            $bootstrap = DB::table('system_bootstraps')
                ->where('key', 'superadmin')
                ->lockForUpdate()
                ->first();

            if ($bootstrap === null || $bootstrap->completed_at !== null) {
                return null;
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $user->forceFill(['role' => UserRole::Superadmin])->save();

            app(AuditTrail::class)->record(
                action: 'user.superadmin_bootstrapped',
                subject: $user,
                metadata: ['role' => UserRole::Superadmin->value],
            );

            DB::table('system_bootstraps')
                ->where('key', 'superadmin')
                ->update([
                    'completed_by' => $user->id,
                    'completed_at' => now(),
                ]);

            return $user;
        });

        if ($user === null) {
            $this->error('A superadmin account already exists. No account was created.');

            return self::FAILURE;
        }

        $this->info('Superadmin account created. Complete email verification before signing in.');

        return self::SUCCESS;
    }
}
