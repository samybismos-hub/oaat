<?php

namespace App\Support\Pages;

use App\Models\Page;

/**
 * Amorçage des pages système : garantit que chaque page attendue par le site
 * public possède sa ligne en base, sans jamais réécrire le contenu existant.
 *
 * Idempotent et non destructif par construction (`firstOrCreate`) : il peut
 * donc être exécuté à chaque déploiement, aussi souvent que nécessaire, sans
 * risque pour le contenu édité dans Filament par le client.
 *
 * Appelé par la migration d'amorçage et par la commande `oaat:pages`.
 */
final class SystemPageProvisioner
{
    /**
     * Crée les pages système absentes et laisse intactes celles qui existent.
     *
     * @return array{created: list<string>, kept: list<string>}
     */
    public function provision(): array
    {
        $created = [];

        foreach (SystemPages::definitions() as $definition) {
            $page = Page::query()->firstOrCreate(
                ['slug' => $definition['slug']],
                $definition,
            );

            if ($page->wasRecentlyCreated) {
                $created[] = $definition['slug'];
            }
        }

        return [
            'created' => $created,
            'kept' => array_values(array_diff(SystemPages::slugs(), $created)),
        ];
    }

    /**
     * Adresses des pages système absentes de la base (audit, aucune écriture).
     *
     * @return list<string>
     */
    public function missing(): array
    {
        $existing = Page::query()
            ->whereIn('slug', SystemPages::slugs())
            ->pluck('slug')
            ->all();

        return array_values(array_diff(SystemPages::slugs(), $existing));
    }
}
