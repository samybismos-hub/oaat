<?php

namespace App\Console\Commands;

use App\Support\Pages\SystemPageProvisioner;
use Illuminate\Console\Command;

/**
 * Amorce les pages système du site public.
 *
 * Non destructif : la commande ne crée que les pages absentes et laisse
 * intactes celles qui existent (aucune confirmation demandée, donc utilisable
 * telle quelle dans un script de déploiement).
 */
class ProvisionSystemPagesCommand extends Command
{
    protected $signature = 'oaat:pages
                            {action=provision : "provision" (crée les pages manquantes) ou "check" (audit, aucune écriture)}';

    protected $description = 'Amorce les pages système du site public (idempotent, jamais destructif)';

    public function handle(SystemPageProvisioner $provisioner): int
    {
        $action = (string) $this->argument('action');

        return match ($action) {
            'provision' => $this->provision($provisioner),
            'check' => $this->check($provisioner),
            default => $this->unknownAction($action),
        };
    }

    /**
     * Crée les pages système absentes.
     */
    private function provision(SystemPageProvisioner $provisioner): int
    {
        $result = $provisioner->provision();

        if ($result['created'] === []) {
            $this->info('Aucune page système à créer : les '.count($result['kept']).' pages sont déjà en base.');

            return self::SUCCESS;
        }

        $this->info('Pages système créées : '.implode(', ', $result['created']));

        return self::SUCCESS;
    }

    /**
     * Audit sans écriture : signale les pages manquantes et échoue s'il y en a.
     * Utilisable comme contrôle avant mise en production.
     */
    private function check(SystemPageProvisioner $provisioner): int
    {
        $missing = $provisioner->missing();

        if ($missing === []) {
            $this->info('Toutes les pages système sont présentes.');

            return self::SUCCESS;
        }

        $this->error('Pages système manquantes : '.implode(', ', $missing).'.');
        $this->line('Corrigez avec : php artisan oaat:pages provision');

        return self::FAILURE;
    }

    private function unknownAction(string $action): int
    {
        $this->error("Action inconnue : « {$action} ». Utilisez « provision » ou « check ».");

        return self::FAILURE;
    }
}
