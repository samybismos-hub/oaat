<?php

namespace App\Console\Commands;

use App\Support\Import\ClientContentException;
use App\Support\Import\ClientContentImporter;
use App\Support\Import\ImportManifest;
use Illuminate\Console\Command;

/**
 * Importe le contenu éditorial du client livré en JSON.
 *
 * Non destructif et idempotent : les champs vides sont remplis, les valeurs
 * déjà saisies dans Filament sont conservées, aucune ligne n'est créée ni
 * supprimée. La validation précède toute écriture : en cas de fichier
 * incohérent, rien n'est appliqué.
 */
class ImportClientContentCommand extends Command
{
    protected $signature = 'oaat:import-client
                            {--dry-run : Simule l\'import (aucune écriture en base)}
                            {--force : Ignore le manifeste et rejoue l\'import}
                            {--path= : Répertoire contenant pages.json (défaut : database/data/client)}';

    protected $description = 'Importe le contenu éditorial du client (idempotent, jamais destructif)';

    public function handle(ClientContentImporter $importer): int
    {
        $directory = (string) ($this->option('path') ?: database_path('data/client'));

        if (! is_dir($directory)) {
            $this->error("Répertoire introuvable : {$directory}.");

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $manifest = ImportManifest::default();

        if (! $dryRun && ! $this->option('force') && $manifest->matches($directory) && $importer->missingTargets($directory) === []) {
            $this->info('Import déjà appliqué (manifeste à jour) : rien à faire. Utilisez --force pour rejouer.');

            return self::SUCCESS;
        }

        try {
            $stats = $importer->import($directory, $dryRun);
        } catch (ClientContentException $exception) {
            $this->error($exception->getMessage());
            $this->line('Aucune écriture : la validation a échoué avant l\'application.');

            return self::FAILURE;
        }

        if ($stats === []) {
            $this->warn("Aucun fichier à importer dans {$directory}.");

            return self::SUCCESS;
        }

        foreach ($stats as $section => $result) {
            $this->info("{$section} : {$result['filled']} valeur(s) remplie(s), {$result['skipped']} conservée(s).");

            foreach ($result['records'] as $record => $recordStats) {
                $this->line("  - {$record} : {$recordStats['filled']} remplie(s), {$recordStats['skipped']} conservée(s).");
            }
        }

        if ($dryRun) {
            $this->info('Simulation : aucune écriture en base.');

            return self::SUCCESS;
        }

        $manifest->record($directory, $stats);
        $this->info('Import terminé.');

        return self::SUCCESS;
    }
}
