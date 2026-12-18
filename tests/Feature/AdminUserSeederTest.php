<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Le compte de démonstration ne doit jamais exister en production et ne doit
 * jamais réécrire un mot de passe déjà changé.
 */
class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_seeder_est_refuse_en_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.env' => 'production']);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_le_seeder_ne_reinitialise_jamais_un_mot_de_passe(): void
    {
        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'admin@oaat.test')->first();
        $user->forceFill(['password' => Hash::make('mot-de-passe-du-client')])->save();

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@oaat.test')->count());
        $this->assertTrue(Hash::check('mot-de-passe-du-client', $user->fresh()->password));
        $this->assertTrue($user->fresh()->hasRole((string) config('oaat.admin_role', 'admin')));
    }
}
