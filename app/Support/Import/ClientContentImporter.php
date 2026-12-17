<?php

namespace App\Support\Import;

use App\Models\Page;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Importe le contenu éditorial du client (`database/data/client/*.json`).
 *
 * Règle de base : « remplissage seul-si-vide », par champ et par langue.
 *  - l'import ne crée jamais de ligne (les pages sont provisionnées par la
 *    migration / `oaat:pages provision`) ;
 *  - il n'écrase jamais une valeur saisie dans Filament ;
 *  - il ne touche jamais les clés d'identité (slug, title, meta_*), qui
 *    appartiennent au squelette (App\Support\Pages\SystemPages, PATTERNS §20).
 *
 * Deux phases strictes : la validation lit tout le fichier et lève une
 * exception avant la moindre écriture ; l'application se fait dans une
 * transaction, annulée en simulation (`--dry-run`).
 */
class ClientContentImporter
{
    /**
     * Champs éditoriaux importables pour une page (contenu client).
     *
     * @var list<string>
     */
    public const PAGE_FIELDS = ['body', 'vision', 'mission', 'timeline', 'recognitions', 'zones', 'competences'];

    /**
     * Clés présentes dans l'export mais jamais importées : elles relèvent du
     * squelette structurel, pas du contenu client.
     *
     * @var list<string>
     */
    public const PAGE_IDENTITY_FIELDS = ['slug', 'title', 'meta_title', 'meta_description'];

    /**
     * Champs attendus sous forme de texte (HTML pour `body`).
     *
     * @var list<string>
     */
    private const PAGE_STRING_FIELDS = ['body', 'vision', 'mission'];

    /**
     * Champs attendus sous forme de liste d'objets (Repeaters Filament).
     *
     * @var list<string>
     */
    private const PAGE_ARRAY_FIELDS = ['timeline', 'recognitions', 'zones', 'competences'];

    /** @var list<string> */
    private const LOCALES = ['fr', 'en'];

    private const PAGES_FILE = 'pages.json';

    /**
     * Applique le contenu client présent dans le répertoire donné.
     *
     * @return array<string, array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}>
     *                                                                                                                           Sections réellement traitées ; tableau vide si aucun fichier.
     *
     * @throws ClientContentException
     */
    public function import(string $directory, bool $dryRun = false): array
    {
        $path = $this->filePath($directory, self::PAGES_FILE);

        if (! is_file($path)) {
            return [];
        }

        $plan = $this->planPages($path, $this->readJson($path));

        return ['pages' => $this->transactional($dryRun, fn (): array => $this->applyPages($plan))];
    }

    /**
     * Pages citées par l'import qui n'existent pas encore en base.
     *
     * Lecture seule, aucune exception sur les clés inconnues : sert au
     * manifeste (import déjà appliqué ?) et à l'audit `oaat:pages check`.
     *
     * @return list<string>
     */
    public function missingTargets(string $directory): array
    {
        $path = $this->filePath($directory, self::PAGES_FILE);

        if (! is_file($path)) {
            return [];
        }

        $slugs = [];

        foreach ($this->readJson($path) as $slug => $value) {
            if (! is_string($slug) || str_starts_with($slug, '_')) {
                continue;
            }

            $slugs[] = $slug;
        }

        if ($slugs === []) {
            return [];
        }

        $existing = Page::whereIn('slug', $slugs)->pluck('slug')->all();

        return array_values(array_diff($slugs, $existing));
    }

    /**
     * Une valeur est « vide » quand elle peut être remplacée par l'import.
     */
    public static function isBlankValue(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        if (is_array($value)) {
            return $value === [];
        }

        return false;
    }

    /**
     * Phase A : valide le fichier entier et calcule les écritures à faire.
     * Aucune écriture, aucune exception de base de données.
     *
     * @param  array<string, mixed>  $payload
     * @return list<array{page: Page, writes: array<string, array<string, mixed>>, skipped: int}>
     */
    private function planPages(string $path, array $payload): array
    {
        $file = basename($path);
        $plan = [];

        foreach ($payload as $slug => $fields) {
            if (is_string($slug) && str_starts_with($slug, '_')) {
                continue; // métadonnées du fichier (_readme…)
            }

            if (! is_string($slug) || ! is_array($fields)) {
                throw ClientContentException::forRecord($file, (string) $slug, 'entrée invalide : un objet de champs par page attendu.');
            }

            $page = Page::where('slug', $slug)->first();

            if ($page === null) {
                throw ClientContentException::forRecord($file, $slug, 'page absente — lancez « php artisan oaat:pages provision ».');
            }

            $plan[] = $this->planPage($file, $page, $fields);
        }

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{page: Page, writes: array<string, array<string, mixed>>, skipped: int}
     */
    private function planPage(string $file, Page $page, array $fields): array
    {
        $current = $page->getTranslations();
        $writes = [];
        $skipped = 0;

        foreach ($fields as $field => $translations) {
            $field = (string) $field;

            if (in_array($field, self::PAGE_IDENTITY_FIELDS, true)) {
                continue; // identité / SEO : propriété du squelette, jamais importée
            }

            if (! in_array($field, self::PAGE_FIELDS, true)) {
                throw ClientContentException::forField($file, $page->slug, $field, 'champ inconnu — champs autorisés : '.implode(', ', self::PAGE_FIELDS).'.');
            }

            if (! is_array($translations)) {
                throw ClientContentException::forField($file, $page->slug, $field, 'objet { "fr": … } attendu.');
            }

            foreach ($translations as $locale => $value) {
                $locale = (string) $locale;

                if (! in_array($locale, self::LOCALES, true)) {
                    throw ClientContentException::forField($file, $page->slug, $field, "langue « {$locale} » inconnue — attendu : ".implode(', ', self::LOCALES).'.');
                }

                if (self::isBlankValue($value)) {
                    continue; // rien à importer pour cette langue
                }

                $this->assertType($file, $page->slug, $field, $value);

                if (self::isBlankValue($current[$field][$locale] ?? null)) {
                    $writes[$field][$locale] = $value;

                    continue;
                }

                $skipped++;
            }
        }

        return ['page' => $page, 'writes' => $writes, 'skipped' => $skipped];
    }

    private function assertType(string $file, string $slug, string $field, mixed $value): void
    {
        if (in_array($field, self::PAGE_STRING_FIELDS, true) && ! is_string($value)) {
            throw ClientContentException::forField($file, $slug, $field, 'texte attendu.');
        }

        if (in_array($field, self::PAGE_ARRAY_FIELDS, true) && ! is_array($value)) {
            throw ClientContentException::forField($file, $slug, $field, 'liste d\'objets attendue.');
        }
    }

    /**
     * Phase B : applique le plan. Ne sauvegarde que les pages réellement
     * modifiées (aucun `updated_at` touché inutilement).
     *
     * @param  list<array{page: Page, writes: array<string, array<string, mixed>>, skipped: int}>  $plan
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyPages(array $plan): array
    {
        $filled = 0;
        $skipped = 0;
        $records = [];

        foreach ($plan as $item) {
            $page = $item['page'];
            $pageFilled = 0;

            foreach ($item['writes'] as $field => $translations) {
                foreach ($translations as $locale => $value) {
                    $page->setTranslation($field, $locale, $value);
                    $pageFilled++;
                }
            }

            if ($pageFilled > 0) {
                $page->save();
            }

            $filled += $pageFilled;
            $skipped += $item['skipped'];
            $records[$page->slug] = ['filled' => $pageFilled, 'skipped' => $item['skipped']];
        }

        return ['created' => 0, 'filled' => $filled, 'skipped' => $skipped, 'records' => $records];
    }

    /**
     * Exécute le callback dans une transaction, annulée en simulation.
     *
     * @param  callable(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private function transactional(bool $dryRun, callable $callback): array
    {
        DB::beginTransaction();

        try {
            $stats = $callback();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        $dryRun ? DB::rollBack() : DB::commit();

        return $stats;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ClientContentException
     */
    private function readJson(string $path): array
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw ClientContentException::forFile(basename($path), 'fichier illisible.');
        }

        $payload = json_decode($contents, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw ClientContentException::forFile(basename($path), 'JSON invalide : '.json_last_error_msg().'.');
        }

        if (! is_array($payload)) {
            throw ClientContentException::forFile(basename($path), 'objet JSON attendu (clés = slugs de pages).');
        }

        return $payload;
    }

    private function filePath(string $directory, string $file): string
    {
        return rtrim($directory, '/').'/'.$file;
    }
}
