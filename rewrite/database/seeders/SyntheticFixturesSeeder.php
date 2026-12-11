<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class SyntheticFixturesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Synthetic fixtures can only be seeded in local or testing environments.');
        }

        $tenant = Tenant::firstOrCreate(
            ['slug' => 'sample-wedding-fixture'],
            ['name' => 'Sample Wedding Fixture'],
        );

        $user = User::firstOrNew(['email' => 'client-fixture@example.test']);

        if (! $user->exists) {
            $user->forceFill([
                'name' => 'Client Fixture',
                'password' => Str::random(64),
                'role' => UserRole::Client,
                'tenant_id' => $tenant->getKey(),
            ])->save();
        }
    }
}
