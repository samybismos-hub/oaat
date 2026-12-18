<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Compte d'administration de DÉMONSTRATION (jamais en production).
 *
 * - refusé hors développement : en production, le seul chemin est
 *   `php artisan oaat:admin` ;
 * - `firstOrCreate` : un mot de passe déjà changé par le propriétaire n'est
 *   jamais réécrit (l'ancien `updateOrCreate` remettait `Oaat2026` à chaque
 *   `db:seed`) ;
 * - aucun mot de passe en dur : le compte de démo reçoit un secret aléatoire
 *   et doit être réinitialisé avec `php artisan oaat:admin --reset-password`.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('AdminUserSeeder : compte de démonstration refusé en production. Utilisez « php artisan oaat:admin ».');

            return;
        }

        $user = User::firstOrCreate(
            ['email' => 'admin@oaat.test'],
            [
                'name' => 'Admin',
                'password' => Hash::make(Str::password(32)),
            ],
        );

        $user->assignRole(Role::findOrCreate(
            (string) config('oaat.admin_role', 'admin'),
            (string) config('auth.defaults.guard'),
        ));

        $this->command?->info('Compte de démonstration admin@oaat.test prêt. Mot de passe : définissez-le avec « php artisan oaat:admin --reset-password ».');
    }
}
