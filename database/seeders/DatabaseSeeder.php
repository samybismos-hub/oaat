<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Ordre d'exécution important :
     * - les partenaires doivent exister avant les projets (table pivot project_partner) ;
     * - les domaines doivent exister avant les projets (clé étrangère domain_id).
     *
     * Garde-fou : ces données sont des DÉMONSTRATIONS. En production, `db:seed`
     * écraserait le contenu saisi par le client (plusieurs seeders utilisent
     * `updateOrCreate`) et créerait un compte d'administration connu. Le seul
     * chemin de remplissage en production est `php artisan oaat:import-client`.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Données de démonstration : refusé en production. Utilisez « php artisan oaat:import-client ».');

            return;
        }

        $this->call([
            SettingSeeder::class,
            PageSeeder::class,
            TeamMemberSeeder::class,
            PartnerSeeder::class,
            DomainSeeder::class,
            ProjectSeeder::class,
            ActualitySeeder::class,
            DocumentSeeder::class,
            AlbumSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
