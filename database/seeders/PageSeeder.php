<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Support\Import\ClientContentImporter;
use App\Support\Pages\SystemPages;
use Illuminate\Database\Seeder;

/**
 * Remet en place le squelette des pages système, puis applique le contenu
 * client livré dans database/data/client.
 *
 * Le squelette lui-même vit dans App\Support\Pages\SystemPages (source unique) ;
 * le contenu éditorial vit dans database/data/client/pages.json. Ce seeder ne
 * doit donc jamais contenir ni l'un ni l'autre.
 *
 * Développement et CI uniquement : `updateOrCreate()` réécrit le squelette, donc
 * ne jamais lancer ce seeder sur une base de production, sous peine d'effacer
 * les corrections faites dans Filament. En déploiement, utiliser la migration
 * d'amorçage, `php artisan oaat:pages provision` puis `oaat:import-client`, qui
 * sont non destructifs.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SystemPages::definitions() as $definition) {
            Page::updateOrCreate(['slug' => $definition['slug']], $definition);
        }

        // `migrate:fresh --seed` doit rendre le site complet, contenu compris.
        app(ClientContentImporter::class)->import(database_path('data/client'));
    }
}
