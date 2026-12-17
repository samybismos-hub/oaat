<?php

namespace Database\Seeders;

use App\Support\Import\ClientContentImporter;
use App\Support\Import\ImportManifest;
use Illuminate\Database\Seeder;

/**
 * Importe le contenu client livré dans database/data/client (pages.json).
 *
 * Même contrat que `php artisan oaat:import-client` : remplissage
 * seul-si-vide, jamais destructif, manifeste pour éviter de rejouer un import
 * déjà appliqué. **Ne pas** brancher ce seeder sur DatabaseSeeder : en
 * production, la commande (ou la procedure de déploiement) est la seule voie.
 */
class ImportClientSeeder extends Seeder
{
    /** Ignore le manifeste et rejoue l'import (reste non destructif). */
    public bool $force = false;

    /** Répertoire alternatif contenant pages.json. */
    public ?string $directory = null;

    public function run(): void
    {
        $directory = $this->directory ?? database_path('data/client');
        $manifest = ImportManifest::default();
        $importer = app(ClientContentImporter::class);

        if (! $this->force && $manifest->matches($directory) && $importer->missingTargets($directory) === []) {
            $this->command?->info('Import client déjà appliqué (manifeste à jour) : rien à faire.');

            return;
        }

        $stats = $importer->import($directory);

        if ($stats === []) {
            $this->command?->warn("Aucun fichier à importer dans {$directory}.");

            return;
        }

        $manifest->record($directory, $stats);

        foreach ($stats as $section => $result) {
            $this->command?->info("{$section} : {$result['filled']} valeur(s) importée(s), {$result['skipped']} conservée(s).");
        }
    }
}
