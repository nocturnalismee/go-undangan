<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Tenant;
use App\Models\User;
use App\Support\AuditTrail;
use App\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $tenantName = trim($input['name']);
            $slugPrefix = Str::limit(Str::slug($tenantName) ?: 'client', 68, '');

            $tenant = Tenant::create([
                'name' => $tenantName,
                'slug' => $slugPrefix.'-'.Str::lower(Str::random(8)),
            ]);

            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $user->tenant()->associate($tenant);
            $user->forceFill(['role' => UserRole::Client])->save();

            app(AuditTrail::class)->record(
                action: 'user.registered',
                subject: $user,
                metadata: ['role' => UserRole::Client->value],
                tenantId: $tenant->getKey(),
            );

            return $user;
        });
    }
}
