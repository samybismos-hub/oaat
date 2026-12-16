<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Support\Pages\SystemPages;
use Illuminate\Database\Seeder;

/**
 * Remet en place le contenu de référence des pages système.
 *
 * Le contenu lui-même vit dans App\Support\Pages\SystemPages (source unique) :
 * ce seeder ne fait que l'appliquer, et ne doit donc jamais en contenir.
 *
 * Développement et CI uniquement : `updateOrCreate()` réécrit le contenu, donc
 * ne jamais lancer ce seeder sur une base de production, sous peine d'effacer
 * les corrections faites dans Filament. En déploiement, utiliser la migration
 * d'amorçage ou `php artisan oaat:pages provision`, qui sont non destructifs.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SystemPages::definitions() as $definition) {
            Page::updateOrCreate(['slug' => $definition['slug']], $definition);
        }
    }
}
