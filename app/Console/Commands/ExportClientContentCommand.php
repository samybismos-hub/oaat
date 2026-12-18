<?php

namespace App\Console\Commands;

use App\Models\Actuality;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Support\Import\ClientContentImporter;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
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
     * Sections exportées. Les `documents` partent en métadonnées ; leurs
     * binaires ne suivent qu'avec `--with-files`. `albums` restent hors
     * périmètre : une galerie n'existe pas sans ses photos.
     *
     * @var list<string>
     */
    private const SECTIONS = ['pages', 'settings', 'team', 'partners', 'domains', 'projects', 'actualities', 'documents'];

    /**
     * Sous-répertoire des binaires exportés (même nom que côté import).
     */
    private const DOCUMENT_DIRECTORY = 'documents';

    private const README = 'Contenu de référence à valider par le client. Import unique : ne remplit que les champs vides (jamais slug, title, meta_* des pages, jamais d\'identifiant ni de clé étrangère).';

    protected $signature = 'oaat:export-client
                            {--path= : Répertoire de sortie (défaut : database/data/client)}
                            {--pages : Exporter uniquement la section des pages}
                            {--section= : N\'exporter qu\'une section (liste séparée par des virgules)}
                            {--with-files : Copier les binaires des documents dans documents/}';

    protected $description = 'Exporte le contenu client de la base vers database/data/client (JSON versionné)';

    public function handle(): int
    {
        $directory = (string) ($this->option('path') ?: database_path('data/client'));
        $sections = $this->sections();
        $exported = 0;

        File::ensureDirectoryExists($directory);

        foreach ($sections as $section) {
            $payload = match ($section) {
                'pages' => $this->pagesPayload(),
                'settings' => $this->settingsPayload(),
                'team' => $this->teamPayload(),
                'partners' => $this->partnersPayload(),
                'domains' => $this->domainsPayload(),
                'projects' => $this->projectsPayload(),
                'actualities' => $this->actualitiesPayload(),
                'documents' => $this->documentsPayload($directory),
            };

            if ($payload === null) {
                $this->warn("{$section} : aucune donnée en base, fichier non écrit.");

                continue;
            }

            $this->write($directory.'/'.$section.'.json', $payload);
            $exported++;
        }

        $this->info("Export terminé : {$exported} fichier(s) dans {$directory}.");

        if ($this->option('with-files')) {
            $copied = count(array_filter(glob($directory.'/'.self::DOCUMENT_DIRECTORY.'/*') ?: [], 'is_file'));
            $this->info("{$copied} binaire(s) copié(s) dans {$directory}/" . self::DOCUMENT_DIRECTORY . '.');
        }

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function sections(): array
    {
        if ($this->option('pages')) {
            return ['pages'];
        }

        $section = (string) $this->option('section');

        if ($section === '') {
            return self::SECTIONS;
        }

        $requested = array_values(array_filter(array_map('trim', explode(',', $section))));

        return array_values(array_intersect(self::SECTIONS, $requested));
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
     * @return ?array<string, mixed>
     */
    private function settingsPayload(): ?array
    {
        $setting = Setting::current();

        if ($setting === null) {
            return null;
        }

        $payload = ['_readme' => self::README];

        foreach (ClientContentImporter::SETTING_FIELDS as $field) {
            $this->exportValue($payload, $setting, $field);
        }

        return $payload;
    }

    /**
     * @return ?list<array<string, mixed>>
     */
    private function teamPayload(): ?array
    {
        $members = TeamMember::query()->orderBy('position')->orderBy('id')->get();

        if ($members->isEmpty()) {
            return null;
        }

        $payload = [['_readme' => self::README]];

        foreach ($members as $member) {
            $record = [];

            foreach (ClientContentImporter::TEAM_FIELDS as $field) {
                $this->exportValue($record, $member, $field);
            }

            $payload[] = $record;
        }

        return $payload;
    }

    /**
     * @return ?list<array<string, mixed>>
     */
    private function partnersPayload(): ?array
    {
        $partners = Partner::query()->orderBy('name')->get();

        if ($partners->isEmpty()) {
            return null;
        }

        $payload = [['_readme' => self::README]];

        foreach ($partners as $partner) {
            $record = [];

            foreach (ClientContentImporter::PARTNER_FIELDS as $field) {
                $this->exportValue($record, $partner, $field, $field === 'category' ? $partner->category?->value : null);
            }

            $payload[] = $record;
        }

        return $payload;
    }

    /**
     * @return ?list<array<string, mixed>>
     */
    private function domainsPayload(): ?array
    {
        $domains = Domain::query()->orderBy('position')->orderBy('slug')->get();

        if ($domains->isEmpty()) {
            return null;
        }

        $payload = [['_readme' => self::README]];

        foreach ($domains as $domain) {
            $record = [];

            foreach (ClientContentImporter::DOMAIN_FIELDS as $field) {
                $this->exportValue($record, $domain, $field);
            }

            $payload[] = $record;
        }

        return $payload;
    }

    /**
     * @return ?list<array<string, mixed>>
     */
    private function projectsPayload(): ?array
    {
        $projects = Project::query()->with('domain')->orderBy('id')->get();

        if ($projects->isEmpty()) {
            return null;
        }

        $payload = [['_readme' => self::README]];

        foreach ($projects as $project) {
            $record = [];

            foreach (ClientContentImporter::PROJECT_FIELDS as $field) {
                $value = match ($field) {
                    'domain' => $project->domain?->slug,
                    'status' => $project->status?->value,
                    'start_date' => $project->start_date?->toDateString(),
                    'end_date' => $project->end_date?->toDateString(),
                    'published_at' => $project->published_at?->format('Y-m-d H:i:s'),
                    'budget_amount' => $project->budget_amount === null ? null : (float) $project->budget_amount,
                    'partners' => $this->projectPartners($project),
                    default => null,
                };

                $this->exportValue($record, $project, $field, $value);
            }

            $payload[] = $record;
        }

        return $payload;
    }

    /**
     * Carte `{ "PNUD": "funder" }` : le rôle d'un partenaire n'existe que dans
     * le couple (projet, partenaire).
     *
     * @return ?array<string, ?string>
     */
    private function projectPartners(Project $project): ?array
    {
        if ($project->partners()->count() === 0) {
            return null;
        }

        $partners = [];

        foreach ($project->partners as $partner) {
            $partners[$partner->name] = $partner->pivot?->role?->value;
        }

        return $partners;
    }

    /**
     * @return ?list<array<string, mixed>>
     */
    private function actualitiesPayload(): ?array
    {
        $actualities = Actuality::query()->orderBy('id')->get();

        if ($actualities->isEmpty()) {
            return null;
        }

        $payload = [['_readme' => self::README]];

        foreach ($actualities as $actuality) {
            $record = [];

            foreach (ClientContentImporter::ACTUALITY_FIELDS as $field) {
                $value = match ($field) {
                    'category' => $actuality->category?->value,
                    'published_at' => $actuality->published_at?->format('Y-m-d H:i:s'),
                    default => null,
                };

                $this->exportValue($record, $actuality, $field, $value);
            }

            $payload[] = $record;
        }

        return $payload;
    }

    /**
     * Métadonnées des documents. `file` reprend le nom du fichier stocké dans la
     * collection Spatie `file` ; `--with-files` le copie dans le sous-répertoire
     * `documents/` pour que le lot soit réimportable tel quel.
     *
     * @return ?list<array<string, mixed>>
     */
    private function documentsPayload(string $directory): ?array
    {
        $documents = Document::query()->orderBy('id')->get();

        if ($documents->isEmpty()) {
            return null;
        }

        $payload = [['_readme' => self::README.' `file` est relatif au sous-répertoire documents/ (utiliser --with-files).']];
        $withFiles = (bool) $this->option('with-files');
        $target = rtrim($directory, '/').'/'.self::DOCUMENT_DIRECTORY;

        if ($withFiles) {
            File::ensureDirectoryExists($target);
        }

        foreach ($documents as $document) {
            $record = [];
            $media = $document->getFirstMedia('file');

            if ($media !== null) {
                $record['file'] = $media->file_name;

                if ($withFiles && is_file($media->getPath())) {
                    copy($media->getPath(), $target.'/'.$media->file_name);
                }
            }

            foreach (['title', 'type', 'theme', 'published_at'] as $field) {
                $value = match ($field) {
                    'type' => $document->type?->value ?? '',
                    'theme' => $document->theme?->value ?? '',
                    'published_at' => $document->published_at?->format('Y-m-d H:i:s') ?? '',
                    default => null,
                };

                $this->exportValue($record, $document, $field, $value);
            }

            $payload[] = $record;
        }

        return $payload;
    }

    /**
     * Ajoute un champ au JSON : traductions non vides pour un champ traduit,
     * valeur brute sinon. Une valeur vide n'est jamais exportée (le contrat
     * n'écrit que ce qui existe).
     *
     * @param  array<string, mixed>  $record
     * @param  mixed  $value  valeur imposée (date, enum, relation)
     */
    private function exportValue(array &$record, Model $model, string $field, mixed $value = null): void
    {
        if ($value === null) {
            $value = in_array($field, $model->getTranslatableAttributes(), true)
                ? array_filter(
                    $model->getTranslations($field),
                    fn (mixed $translation): bool => ! ClientContentImporter::isBlankValue($translation),
                )
                : $model->getAttribute($field);
        }

        if (ClientContentImporter::isBlankValue($value)) {
            return;
        }

        $record[$field] = $value;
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
