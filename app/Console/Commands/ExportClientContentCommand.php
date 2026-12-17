<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Support\Import\ClientContentImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Exporte le contenu client de la base vers `database/data/client` (JSON
 * versionné, relisible en revue) : c'est la seule source de vérité que
 * l'import rejoue. Écriture atomique (fichier temporaire puis rename) pour ne
 * jamais laisser un JSON tronqué.
 */
class ExportClientContentCommand extends Command
{
    /**
     * Sections disponibles. Les autres entités (settings, partenaires,
     * projets…) seront ajoutées avec le lot d'import complet.
     *
     * @var list<string>
     */
    private const SECTIONS = ['pages'];

    private const README = 'Contenu de référence à valider par le client. Import unique : ne remplit que les champs vides (jamais slug, title, meta_*).';

    protected $signature = 'oaat:export-client
                            {--path= : Répertoire de sortie (défaut : database/data/client)}
                            {--pages : Exporter uniquement la section des pages}';

    protected $description = 'Exporte le contenu client de la base vers database/data/client (JSON versionné)';

    public function handle(): int
    {
        $directory = (string) ($this->option('path') ?: database_path('data/client'));
        $sections = $this->option('pages') ? ['pages'] : self::SECTIONS;
        $exported = 0;

        File::ensureDirectoryExists($directory);

        foreach ($sections as $section) {
            $payload = match ($section) {
                'pages' => $this->pagesPayload(),
                default => [],
            };

            $this->write($directory.'/'.$section.'.json', $payload);
            $exported++;
        }

        $this->info("Export terminé : {$exported} fichier(s) dans {$directory}.");

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function pagesPayload(): array
    {
        $payload = ['_readme' => self::README];

        $pages = Page::whereIn('slug', Page::SYSTEM_SLUGS)->get()
            ->sortBy(fn (Page $page): int => (int) array_search($page->slug, Page::SYSTEM_SLUGS, true));

        foreach ($pages as $page) {
            $fields = [];

            foreach (ClientContentImporter::PAGE_FIELDS as $field) {
                $translations = array_filter(
                    $page->getTranslations($field),
                    fn (mixed $value): bool => ! ClientContentImporter::isBlankValue($value),
                );

                if ($translations !== []) {
                    $fields[$field] = $translations;
                }
            }

            if ($fields !== []) {
                $payload[$page->slug] = $fields;
            }
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function write(string $file, array $payload): void
    {
        $temporary = $file.'.tmp';

        file_put_contents(
            $temporary,
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL,
        );

        rename($temporary, $file);
    }
}
