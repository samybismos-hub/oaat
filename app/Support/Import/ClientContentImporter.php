<?php

namespace App\Support\Import;

use App\Enums\ActualityCategory;
use App\Enums\DocumentTheme;
use App\Enums\DocumentType;
use App\Enums\PartnerCategory;
use App\Enums\PartnerRole;
use App\Enums\ProjectStatus;
use App\Models\Actuality;
use App\Models\Document;
use App\Models\Domain;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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

    /**
     * Champs éditables d'une fiche d'équipe.
     *
     * @var list<string>
     */
    public const TEAM_FIELDS = ['name', 'role', 'bio', 'quote', 'position', 'is_founder'];

    /**
     * Champs éditables d'un partenaire.
     *
     * @var list<string>
     */
    public const PARTNER_FIELDS = ['name', 'category', 'description'];

    /**
     * Champs éditables d'un domaine d'intervention.
     *
     * @var list<string>
     */
    public const DOMAIN_FIELDS = [
        'slug', 'name', 'intro', 'objectives', 'activities', 'interventions',
        'formations', 'body', 'meta_title', 'meta_description', 'icon', 'position',
    ];

    /**
     * Champs éditables d'un projet (le domaine est référencé par son slug).
     *
     * @var list<string>
     */
    public const PROJECT_FIELDS = [
        'slug', 'domain', 'status', 'title', 'country', 'city', 'start_date', 'end_date',
        'objectives', 'beneficiaries', 'results', 'contexte', 'objectif_general',
        'composantes', 'credit_photo', 'budget_amount', 'budget_currency',
        'beneficiaries_count', 'beneficiaries_unit', 'is_featured', 'published_at', 'partners',
    ];

    /**
     * Champs éditables d'une actualité.
     *
     * @var list<string>
     */
    public const ACTUALITY_FIELDS = [
        'slug', 'title', 'summary', 'body', 'category', 'published_at',
        'is_featured', 'photo_caption', 'photo_credit',
    ];

    /**
     * Champs éditables d'un document téléchargeable. `file` est le nom du
     * fichier livré dans le sous-répertoire `documents/` ; il est facultatif
     * (un document sans fichier reste un brouillon de catalogue, comme les
     * trois fiches du DocumentSeeder).
     *
     * @var list<string>
     */
    public const DOCUMENT_FIELDS = ['file', 'title', 'type', 'theme', 'published_at'];

    /**
     * Extensions acceptées : miroir des `acceptedFileTypes` de DocumentForm.
     *
     * @var list<string>
     */
    private const DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

    /**
     * Taille maximale d'un fichier livré (20 Mo, comme DocumentForm).
     */
    private const DOCUMENT_MAX_BYTES = 20480 * 1024;

    /**
     * Sous-répertoire du lot qui contient les fichiers binaires.
     */
    private const DOCUMENT_DIRECTORY = 'documents';

    /**
     * Champs du singleton de paramètres institutionnels.
     *
     * @var list<string>
     */
    public const SETTING_FIELDS = [
        'organisation_name', 'email', 'phones', 'addresses', 'socials',
        'stat_projects', 'stat_beneficiaries', 'stat_zones', 'stat_years',
    ];

    /** @var list<string> */
    private const LOCALES = ['fr', 'en'];

    /**
     * Fichier d'import de chaque section. Un fichier absent est une section
     * ignorée (contrat §3) : un client qui ne fournit que `pages.json` garde
     * l'import des pages seul.
     *
     * @var array<string, string>
     */
    private const FILES = [
        'pages' => 'pages.json',
        'settings' => 'settings.json',
        'team' => 'team.json',
        'partners' => 'partners.json',
        'domains' => 'domains.json',
        'projects' => 'projects.json',
        'actualities' => 'actualities.json',
        'documents' => 'documents.json',
    ];

    /**
     * Champs autorisés de chaque section, dans l'ordre où ils sont écrits.
     * Toute autre clé est refusée : mieux vaut un import qui échoue qu'un
     * import qui ignore silencieusement une faute de frappe.
     *
     * @var array<string, list<string>>
     */
    private const SECTION_FIELDS = [
        'settings' => self::SETTING_FIELDS,
        'team' => self::TEAM_FIELDS,
        'partners' => self::PARTNER_FIELDS,
        'domains' => self::DOMAIN_FIELDS,
        'projects' => self::PROJECT_FIELDS,
        'actualities' => self::ACTUALITY_FIELDS,
        'documents' => self::DOCUMENT_FIELDS,
    ];

    /**
     * Champs de chaque section qui sont des objets de traduction {fr, en}.
     *
     * @var array<string, list<string>>
     */
    private const TRANSLATABLE_FIELDS = [
        'settings' => ['organisation_name', 'addresses'],
        'team' => ['role', 'bio', 'quote'],
        'partners' => ['description'],
        'domains' => ['name', 'intro', 'objectives', 'activities', 'interventions', 'formations', 'body', 'meta_title', 'meta_description'],
        'projects' => ['title', 'objectives', 'beneficiaries', 'results', 'contexte', 'objectif_general', 'credit_photo'],
        'actualities' => ['title', 'summary', 'body', 'photo_caption', 'photo_credit'],
        'documents' => ['title'],
    ];

    /**
     * Champs traduisibles dont chaque langue est une LISTE de chaînes (et non
     * un texte) : listes des domaines et adresses des paramètres.
     *
     * @var list<string>
     */
    private const TRANSLATION_LIST_FIELDS = ['interventions', 'formations', 'addresses'];

    /**
     * Champs interdits dans tous les fichiers : ils n'appartiennent pas au
     * contenu éditorial (identifiants, horodatages techniques, clé étrangère).
     *
     * `published_at` fait exception : c'est une donnée éditoriale (date de
     * publication choisie par le client).
     *
     * @var list<string>
     */
    private const FORBIDDEN_FIELDS = ['id', 'domain_id', 'created_at', 'updated_at'];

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
        if (! is_dir($directory)) {
            throw ClientContentException::forFile($directory, 'répertoire introuvable.');
        }

        // Phase A — lecture et validation intégrale : zéro écriture. Un fichier
        // incohérent lève ici, avant que quoi que ce soit n'ait été modifié.
        $plan = $this->plan($directory);

        if ($plan === []) {
            return [];
        }

        // Phase B — écriture atomique, annulée en simulation.
        return $this->transactional($dryRun, fn (): array => $this->apply($plan, $dryRun));
    }

    /**
     * Sections livrées dont le contenu n'est pas encore en base.
     *
     * Ne se contente pas de compter des lignes : la migration crée toujours les
     * 7 pages, donc une base vierge « contient » des pages. Pour les pages, on
     * regarde donc les CHAMPS éditoriaux (vides dans toutes les langues) ; pour
     * les autres sections, on compare le nombre de lignes livrées au nombre de
     * lignes en base.
     *
     * Lecture seule, aucune exception sur les clés inconnues : sert au
     * manifeste (import déjà appliqué ?) et à l'audit `oaat:pages check`.
     *
     * @return list<string> sections manquantes, dans l'ordre du contrat
     */
    public function missingTargets(string $directory): array
    {
        $missing = [];

        $pagesPath = $this->filePath($directory, self::FILES['pages']);

        if (is_file($pagesPath) && $this->pagesNeedContent($this->readJson($pagesPath))) {
            $missing[] = 'pages';
        }

        if (is_file($this->filePath($directory, self::FILES['settings'])) && Setting::current() === null) {
            $missing[] = 'settings';
        }

        foreach (['team' => TeamMember::class, 'partners' => Partner::class, 'domains' => Domain::class, 'projects' => Project::class, 'actualities' => Actuality::class] as $section => $model) {
            $path = $this->filePath($directory, self::FILES[$section]);

            if (! is_file($path)) {
                continue;
            }

            $delivered = count($this->records($this->readJson($path)));

            if ($delivered > $model::query()->count()) {
                $missing[] = $section;
            }
        }

        $documents = $this->filePath($directory, self::FILES['documents']);

        if (is_file($documents)) {
            foreach ($this->records($this->readJson($documents), self::FILES['documents']) as $record) {
                $title = is_array($record['title'] ?? null) ? ($record['title']['fr'] ?? null) : null;

                if (is_string($title) && trim($title) !== '' && Document::where('title->fr', trim($title))->doesntExist()) {
                    $missing[] = 'documents';

                    break;
                }
            }
        }

        return $missing;
    }

    /**
     * Une page livrée n'a-t-elle aucun champ éditorial en base ?
     *
     * @param  array<string, mixed>  $payload
     */
    private function pagesNeedContent(array $payload): bool
    {
        foreach ($payload as $slug => $fields) {
            if (! is_string($slug) || str_starts_with($slug, '_') || ! is_array($fields)) {
                continue;
            }

            $page = Page::where('slug', $slug)->first();

            if ($page === null) {
                return true;
            }

            $filled = false;

            foreach (self::PAGE_FIELDS as $field) {
                foreach (self::LOCALES as $locale) {
                    if (! self::isBlankValue($page->getTranslations($field)[$locale] ?? null)) {
                        $filled = true;
                        break 2;
                    }
                }
            }

            if (! $filled) {
                return true;
            }
        }

        return false;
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
     * Phase A : lit tous les fichiers présents et prépare le plan complet.
     *
     * @return array<string, mixed>
     *
     * @throws ClientContentException
     */
    private function plan(string $directory): array
    {
        $plan = [];

        // Référentiels livrés par le même lot : un projet peut citer un domaine
        // ou un partenaire qui n'existe pas encore en base, mais qui sera créé
        // par cette même exécution (les domaines et partenaires sont écrits
        // avant les projets).
        $delivered = [
            'domains' => $this->deliveredKeys($directory, 'domains', 'slug'),
            'partners' => $this->deliveredKeys($directory, 'partners', 'name'),
        ];

        foreach (self::FILES as $section => $file) {
            $path = $this->filePath($directory, $file);

            if (! is_file($path)) {
                continue; // fichier absent = section ignorée (contrat §3)
            }

            $payload = $this->readJson($path);

            $plan[$section] = match ($section) {
                'pages' => $this->planPages($path, $payload),
                'settings' => $this->planSettings($path, $payload),
                'team' => $this->planTeam($path, $payload),
                'partners' => $this->planPartners($path, $payload),
                'domains' => $this->planDomains($path, $payload),
                'projects' => $this->planProjects($path, $payload, $delivered['domains'], $delivered['partners']),
                'actualities' => $this->planActualities($path, $payload),
                'documents' => $this->planDocuments($path, $payload),
            };
        }

        return $plan;
    }

    /**
     * Clés livrées par une section, sans validation métier : elles servent
     * seulement à savoir ce que le lot va créer.
     *
     * @return list<string>
     */
    private function deliveredKeys(string $directory, string $section, string $key): array
    {
        $path = $this->filePath($directory, self::FILES[$section]);

        if (! is_file($path)) {
            return [];
        }

        $keys = [];

        foreach ($this->records($this->readJson($path), self::FILES[$section]) as $record) {
            $value = $record[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                $keys[] = trim($value);
            }
        }

        return $keys;
    }

    /**
     * Phase B : applique le plan. L'ordre respecte les dépendances : le domaine
     * avant le projet, le partenaire avant la ligne pivot.
     *
     * @param  array<string, mixed>  $plan
     * @return array<string, array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}>
     */
    private function apply(array $plan, bool $dryRun = false): array
    {
        $stats = [];

        foreach (['pages', 'settings', 'team', 'partners', 'domains', 'projects', 'actualities', 'documents'] as $section) {
            if (! array_key_exists($section, $plan)) {
                continue;
            }

            $stats[$section] = match ($section) {
                'pages' => $this->applyPages($plan[$section]),
                'settings' => $this->applySettings($plan[$section]),
                'team' => $this->applyTeam($plan[$section]),
                'partners' => $this->applyPartners($plan[$section]),
                'domains' => $this->applyDomains($plan[$section]),
                'projects' => $this->applyProjects($plan[$section]),
                'actualities' => $this->applyActualities($plan[$section]),
                'documents' => $this->applyDocuments($plan[$section], $dryRun),
            };
        }

        return $stats;
    }

    /**
     * Enregistrements d'une section « liste » : la ligne `_readme` est ignorée,
     * chaque autre entrée doit être un objet.
     *
     * @return list<array<string, mixed>>
     *
     * @throws ClientContentException
     */
    private function records(array $payload, ?string $file = null): array
    {
        $records = [];

        foreach ($payload as $index => $record) {
            if (! is_array($record)) {
                throw ClientContentException::forRecord($file ?? 'liste', (string) $index, 'objet attendu pour chaque enregistrement.');
            }

            if (array_key_exists('_readme', $record)) {
                continue;
            }

            $records[] = $record;
        }

        return $records;
    }

    /**
     * Vérifie les clés d'un enregistrement et normalise ses valeurs.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed> attributs prêts à écrire
     *
     * @throws ClientContentException
     */
    private function attributes(string $section, string $file, string $label, array $record): array
    {
        $allowed = self::SECTION_FIELDS[$section];
        $translations = self::TRANSLATABLE_FIELDS[$section];
        $attributes = [];

        foreach ($record as $field => $value) {
            $field = (string) $field;

            if (in_array($field, self::FORBIDDEN_FIELDS, true)) {
                throw ClientContentException::forField($file, $label, $field, 'champ interdit : l\'import ne transporte ni identifiant ni horodatage.');
            }

            if (! in_array($field, $allowed, true)) {
                throw ClientContentException::forField($file, $label, $field, 'champ inconnu — champs autorisés : '.implode(', ', $allowed).'.');
            }

            if (in_array($field, $translations, true)) {
                $attributes[$field] = $this->translations($file, $label, $field, $value, in_array($field, self::TRANSLATION_LIST_FIELDS, true));

                continue;
            }

            $attributes[$field] = $value;
        }

        // Une valeur vide n'est jamais écrite : elle ne remplace pas un défaut
        // de la base et n'a rien à écraser.
        return array_filter(
            $attributes,
            fn (mixed $value): bool => ! self::isBlankValue($value),
        );
    }

    /**
     * Valide un objet de traduction `{ "fr": …, "en": … }`.
     *
     * Le français est obligatoire : c'est le repli de tout le site public (§5).
     * Les langues vides ou nulles sont retirées avant écriture.
     *
     * @return array<string, mixed>
     *
     * @throws ClientContentException
     */
    private function translations(string $file, string $label, string $field, mixed $value, bool $list = false): array
    {
        if (! is_array($value) || $value === []) {
            throw ClientContentException::forField($file, $label, $field, 'objet { "fr": … } attendu.');
        }

        $translations = [];

        foreach ($value as $locale => $translation) {
            $locale = (string) $locale;

            if (! in_array($locale, self::LOCALES, true)) {
                throw ClientContentException::forField($file, $label, $field, "langue « {$locale} » inconnue — attendu : fr, en.");
            }

            if (self::isBlankValue($translation)) {
                continue;
            }

            if ($list) {
                if (! is_array($translation)) {
                    throw ClientContentException::forField($file, $label, $field, 'liste de textes attendue par langue.');
                }

                $translation = $this->strings($file, $label, $field, $translation);

                if ($translation === []) {
                    continue;
                }
            } elseif (! is_string($translation)) {
                throw ClientContentException::forField($file, $label, $field, 'texte attendu par langue.');
            }

            $translations[$locale] = $translation;
        }

        if (! array_key_exists('fr', $translations)) {
            throw ClientContentException::forField($file, $label, $field, 'la version française est obligatoire (repli du site).');
        }

        return $translations;
    }

    /**
     * @return list<string>
     *
     * @throws ClientContentException
     */
    private function strings(string $file, string $label, string $field, array $values): array
    {
        $strings = [];

        foreach ($values as $value) {
            if (! is_string($value) || trim($value) === '') {
                throw ClientContentException::forField($file, $label, $field, 'liste de textes non vides attendue.');
            }

            $strings[] = $value;
        }

        return $strings;
    }

    /**
     * Remplit les valeurs vides d'une ligne existante. Ne touche jamais une
     * valeur déjà renseignée : contrat « remplissage seul-si-vide » étendu aux
     * entités (pas seulement aux pages).
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $except  clés d'identité déjà présentes
     * @return array{filled:int, skipped:int}
     */
    private function fill(Model $model, array $attributes, array $except = []): array
    {
        $filled = 0;
        $skipped = 0;

        foreach ($attributes as $field => $value) {
            if (in_array($field, $except, true) || self::isBlankValue($value)) {
                continue;
            }

            if ($this->isTranslatable($model, $field)) {
                $current = $model->getTranslations($field);

                foreach ($value as $locale => $translation) {
                    if (self::isBlankValue($current[$locale] ?? null)) {
                        $model->setTranslation($field, $locale, $translation);
                        $filled++;
                    } else {
                        $skipped++;
                    }
                }

                continue;
            }

            if (self::isBlankValue($model->getAttribute($field))) {
                $model->setAttribute($field, $value);
                $filled++;
            } else {
                $skipped++;
            }
        }

        if ($filled > 0) {
            $model->save();
        }

        return ['filled' => $filled, 'skipped' => $skipped];
    }

    /**
     * Nombre de valeurs écrites par une création (une valeur par langue pour un
     * champ traduit, une seule valeur sinon).
     */
    private function countValues(Model $model, array $attributes): int
    {
        $count = 0;

        foreach ($attributes as $field => $value) {
            if (self::isBlankValue($value)) {
                continue;
            }

            $count += $this->isTranslatable($model, $field) ? count($value) : 1;
        }

        return $count;
    }

    private function isTranslatable(Model $model, string $field): bool
    {
        return in_array($field, $model->getTranslatableAttributes(), true);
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

    /**
     * Planifie le singleton de paramètres institutionnels.
     *
     * @return array{existing:?Setting, attributes:array<string, mixed>}
     */
    private function planSettings(string $path, array $payload): array
    {
        $file = basename($path);
        $payload = $this->withoutMeta($payload);

        $validator = Validator::make($payload, [
            'email' => ['nullable', 'email'],
            'phones' => ['nullable', 'array'],
            'socials' => ['nullable', 'array'],
            'stat_projects' => ['nullable', 'integer', 'min:0'],
            'stat_beneficiaries' => ['nullable', 'integer', 'min:0'],
            'stat_zones' => ['nullable', 'integer', 'min:0'],
            'stat_years' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($validator->fails()) {
            throw ClientContentException::forRecord($file, 'settings', (string) $validator->errors()->first());
        }

        $attributes = $this->attributes('settings', $file, 'settings', $payload);

        if (array_key_exists('phones', $attributes) && $attributes['phones'] !== null) {
            $attributes['phones'] = $this->strings($file, 'settings', 'phones', $attributes['phones']);
        }

        return ['existing' => Setting::current(), 'attributes' => $attributes];
    }

    /**
     * @param  array{existing:?Setting, attributes:array<string, mixed>}  $plan
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applySettings(array $plan): array
    {
        if ($plan['existing'] === null) {
            $filled = $this->countValues(Setting::create($plan['attributes']), $plan['attributes']);

            return ['created' => 1, 'filled' => $filled, 'skipped' => 0, 'records' => ['settings' => ['filled' => $filled, 'skipped' => 0]]];
        }

        $result = $this->fill($plan['existing'], $plan['attributes']);

        return ['created' => 0, 'filled' => $result['filled'], 'skipped' => $result['skipped'], 'records' => ['settings' => $result]];
    }

    /**
     * Planifie les fiches d'équipe (clé naturelle : le nom).
     */
    private function planTeam(string $path, array $payload): array
    {
        $file = basename($path);
        $plan = [];

        foreach ($this->records($payload, $file) as $record) {
            $label = $this->recordLabel($record, 'name');

            $validator = Validator::make($record, [
                'name' => ['required', 'string', 'max:255'],
                'position' => ['nullable', 'integer', 'min:0'],
                'is_founder' => ['nullable', 'boolean'],
            ]);

            if ($validator->fails()) {
                throw ClientContentException::forRecord($file, $label, (string) $validator->errors()->first());
            }

            $attributes = $this->attributes('team', $file, $label, $record);

            $plan[] = [
                'label' => $label,
                'keys' => ['name' => (string) $attributes['name']],
                'model' => TeamMember::where('name', (string) $attributes['name'])->first(),
                'attributes' => $attributes,
                'relations' => [],
            ];
        }

        return $plan;
    }

    /**
     * Planifie les partenaires (clé naturelle : le nom).
     */
    private function planPartners(string $path, array $payload): array
    {
        $file = basename($path);
        $categories = array_map(fn (PartnerCategory $category): string => $category->value, PartnerCategory::cases());
        $plan = [];

        foreach ($this->records($payload, $file) as $record) {
            $label = $this->recordLabel($record, 'name');

            $validator = Validator::make($record, [
                'name' => ['required', 'string', 'max:255'],
                'category' => ['nullable', 'in:'.implode(',', $categories)],
            ]);

            if ($validator->fails()) {
                throw ClientContentException::forRecord($file, $label, (string) $validator->errors()->first());
            }

            $attributes = $this->attributes('partners', $file, $label, $record);

            $plan[] = [
                'label' => $label,
                'keys' => ['name' => (string) $attributes['name']],
                'model' => Partner::where('name', (string) $attributes['name'])->first(),
                'attributes' => $attributes,
                'relations' => [],
            ];
        }

        return $plan;
    }

    /**
     * Applique un plan « liste » : création quand la clé n'existe pas encore,
     * remplissage des seuls champs vides sinon. Aucun `updateOrCreate`.
     *
     * @param  list<array{label:string, keys:array<string, mixed>, model:?Model, attributes:array<string, mixed>}>  $plan
     * @param  callable(array<string, mixed>): Model  $create
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyList(array $plan, callable $create): array
    {
        $created = 0;
        $filled = 0;
        $skipped = 0;
        $records = [];

        foreach ($plan as $item) {
            if ($item['model'] === null) {
                $values = $this->countValues($create($item['attributes']), $item['attributes']);
                $created++;
                $filled += $values;
                $records[$item['label']] = ['filled' => $values, 'skipped' => 0];

                continue;
            }

            $result = $this->fill($item['model'], $item['attributes'], array_keys($item['keys']));

            $filled += $result['filled'];
            $skipped += $result['skipped'];
            $records[$item['label']] = $result;
        }

        return ['created' => $created, 'filled' => $filled, 'skipped' => $skipped, 'records' => $records];
    }

    /**
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyTeam(array $plan): array
    {
        return $this->applyList($plan, fn (array $attributes): TeamMember => TeamMember::create($attributes));
    }

    /**
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyPartners(array $plan): array
    {
        return $this->applyList($plan, fn (array $attributes): Partner => Partner::create($attributes));
    }

    private function withoutMeta(array $payload): array
    {
        return array_filter(
            $payload,
            fn (mixed $value, string $key): bool => ! str_starts_with($key, '_'),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private function recordLabel(array $record, string $key): string
    {
        $value = $record[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : '(sans clé)';
    }

    /**
     * Planifie les domaines d'intervention (clé : le slug, unique en base).
     */
    private function planDomains(string $path, array $payload): array
    {
        $file = basename($path);
        $plan = [];

        foreach ($this->records($payload, $file) as $record) {
            $label = $this->recordLabel($record, 'slug');

            $validator = Validator::make($record, [
                'slug' => ['required', 'string', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
                'icon' => ['nullable', 'string'],
                'position' => ['nullable', 'integer', 'min:0'],
            ]);

            if ($validator->fails()) {
                throw ClientContentException::forRecord($file, $label, (string) $validator->errors()->first());
            }

            $attributes = $this->attributes('domains', $file, $label, $record);

            $plan[] = [
                'label' => $label,
                'keys' => ['slug' => (string) $attributes['slug']],
                'model' => Domain::where('slug', (string) $attributes['slug'])->first(),
                'attributes' => $attributes,
                'relations' => [],
            ];
        }

        return $plan;
    }

    /**
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyDomains(array $plan): array
    {
        return $this->applyList($plan, fn (array $attributes): Domain => Domain::create($attributes));
    }

    /**
     * Planifie les projets : le domaine et les partenaires sont RÉSOLUS ici,
     * avant toute écriture. Une référence introuvable lève donc avant que le
     * premier projet ne soit créé (fini l'état partiel du ProjectSeeder).
     */
    private function planProjects(string $path, array $payload, array $deliveredDomains = [], array $deliveredPartners = []): array
    {
        $file = basename($path);
        $statuses = array_map(fn (ProjectStatus $status): string => $status->value, ProjectStatus::cases());
        $plan = [];

        foreach ($this->records($payload, $file) as $record) {
            $label = $this->recordLabel($record, 'slug');

            $validator = Validator::make($record, [
                'slug' => ['required', 'string', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
                'domain' => ['required', 'string'],
                'status' => ['required', 'in:'.implode(',', $statuses)],
                'country' => ['nullable', 'string', 'max:255'],
                'city' => ['nullable', 'string', 'max:255'],
                'start_date' => ['nullable', 'date_format:Y-m-d'],
                'end_date' => ['nullable', 'date_format:Y-m-d'],
                'published_at' => ['nullable', 'date'],
                'budget_amount' => ['nullable', 'numeric'],
                'budget_currency' => ['nullable', 'string', 'max:3'],
                'beneficiaries_count' => ['nullable', 'integer', 'min:0'],
                'beneficiaries_unit' => ['nullable', 'string', 'max:50'],
                'is_featured' => ['nullable', 'boolean'],
                'composantes' => ['nullable', 'array'],
                'partners' => ['nullable', 'array'],
            ]);

            if ($validator->fails()) {
                throw ClientContentException::forRecord($file, $label, (string) $validator->errors()->first());
            }

            $domainSlug = (string) $record['domain'];

            if (Domain::where('slug', $domainSlug)->doesntExist() && ! in_array($domainSlug, $deliveredDomains, true)) {
                throw ClientContentException::forField($file, $label, 'domain', "domaine « {$domainSlug} » introuvable — référencez un slug livré dans domains.json.");
            }

            $attributes = $this->attributes('projects', $file, $label, array_diff_key($record, ['domain' => true, 'partners' => true]));

            $composantes = $this->composantes($file, $label, $record['composantes'] ?? []);

            if ($composantes !== []) {
                $attributes['composantes'] = $composantes;
            }

            $plan[] = [
                'label' => $label,
                'keys' => ['slug' => (string) $attributes['slug']],
                'model' => Project::where('slug', (string) $attributes['slug'])->first(),
                'attributes' => $attributes,
                'domain' => $domainSlug,
                'relations' => $this->partners($file, $label, $record['partners'] ?? [], $deliveredPartners),
            ];
        }

        return $plan;
    }

    /**
     * Valide et normalise le tableau des composantes (Repeater Filament).
     *
     * @return list<array<string, string>>
     */
    private function composantes(string $file, string $label, mixed $value): array
    {
        if ($value === null || $value === []) {
            return [];
        }

        if (! is_array($value)) {
            throw ClientContentException::forField($file, $label, 'composantes', 'liste d\'objets attendue.');
        }

        $allowed = ['nom_fr', 'nom_en', 'prevoit_fr', 'prevoit_en', 'resultat_fr', 'resultat_en'];
        $composantes = [];

        foreach ($value as $index => $composante) {
            if (! is_array($composante)) {
                throw ClientContentException::forField($file, $label, 'composantes', "composantes[{$index}] : objet attendu.");
            }

            foreach ($composante as $field => $text) {
                if (! in_array((string) $field, $allowed, true)) {
                    throw ClientContentException::forField($file, $label, 'composantes', "composantes[{$index}] : champ « {$field} » inconnu — attendu : ".implode(', ', $allowed).'.');
                }

                if (! is_null($text) && ! is_string($text)) {
                    throw ClientContentException::forField($file, $label, 'composantes', "composantes[{$index}].{$field} : texte attendu.");
                }
            }

            if (trim((string) ($composante['nom_fr'] ?? '')) === '') {
                throw ClientContentException::forField($file, $label, 'composantes', "composantes[{$index}] : nom_fr obligatoire.");
            }

            $composantes[] = array_filter(
                $composante,
                fn (mixed $text): bool => is_string($text) && trim($text) !== '',
            );
        }

        return $composantes;
    }

    /**
     * Valide la carte `{ "PNUD": "funder" }`.
     *
     * Le partenaire peut ne pas encore exister en base : il suffit qu'il soit
     * livré par `partners.json` du même lot (écrit avant les projets).
     *
     * @return list<array{name:string, role:?string}>
     */
    private function partners(string $file, string $label, mixed $value, array $deliveredPartners = []): array
    {
        if ($value === null || $value === []) {
            return [];
        }

        if (! is_array($value)) {
            throw ClientContentException::forField($file, $label, 'partners', 'objet { "Nom du partenaire": "funder" } attendu.');
        }

        $roles = array_map(fn (PartnerRole $role): string => $role->value, PartnerRole::cases());

        $relations = [];

        foreach ($value as $name => $role) {
            $name = trim((string) $name);

            if (Partner::where('name', $name)->doesntExist() && ! in_array($name, $deliveredPartners, true)) {
                throw ClientContentException::forField($file, $label, 'partners', "partenaire « {$name} » introuvable — référencez un nom livré dans partners.json.");
            }

            if ($role !== null && ! in_array($role, $roles, true)) {
                throw ClientContentException::forField($file, $label, 'partners', "partenaire « {$name} » : rôle attendu funder, implementer ou null.");
            }

            $relations[] = ['name' => $name, 'role' => $role];
        }

        return $relations;
    }

    /**
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyProjects(array $plan): array
    {
        $created = 0;
        $filled = 0;
        $skipped = 0;
        $records = [];

        foreach ($plan as $item) {
            // Résolu ici, et non dans le plan : le domaine peut avoir été créé
            // par cette même exécution (applyDomains passe avant applyProjects).
            $domain = Domain::where('slug', $item['domain'])->firstOrFail();

            $item['attributes']['domain_id'] = $domain->id;

            if ($item['model'] === null) {
                $model = Project::create($item['attributes']);
                $values = $this->countValues($model, $item['attributes']);
                $created++;
                $filled += $values;
                $records[$item['label']] = ['filled' => $values, 'skipped' => 0];
            } else {
                $model = $item['model'];
                $result = $this->fill($model, $item['attributes'], array_keys($item['keys']));
                $filled += $result['filled'];
                $skipped += $result['skipped'];
                $records[$item['label']] = $result;
            }

            $attached = $this->attachPartners($model, $item['relations']);

            if ($attached > 0) {
                $filled += $attached;
                $records[$item['label']]['filled'] += $attached;
            }
        }

        return ['created' => $created, 'filled' => $filled, 'skipped' => $skipped, 'records' => $records];
    }

    /**
     * Attache les partenaires MANQUANTS d'un projet. Une ligne pivot déjà
     * présente n'est jamais modifiée : le rôle saisi par le client reste.
     *
     * @param  list<array{name:string, role:?string}>  $relations
     * @return int nombre de lignes pivot écrites
     */
    private function attachPartners(Project $project, array $relations): int
    {
        if ($relations === []) {
            return 0;
        }

        $existing = DB::table('project_partner')
            ->where('project_id', $project->getKey())
            ->pluck('partner_id')
            ->all();

        $attach = [];

        foreach ($relations as $relation) {
            $partner = Partner::where('name', $relation['name'])->firstOrFail();

            if (in_array($partner->id, $existing, true)) {
                continue;
            }

            $attach[$partner->id] = ['role' => $relation['role']];
        }

        if ($attach === []) {
            return 0;
        }

        $project->partners()->attach($attach);

        return count($attach);
    }

    /**
     * Planifie les actualités (clé : le slug, unique en base).
     */
    private function planActualities(string $path, array $payload): array
    {
        $file = basename($path);
        $categories = array_map(fn (ActualityCategory $category): string => $category->value, ActualityCategory::cases());
        $plan = [];

        foreach ($this->records($payload, $file) as $record) {
            $label = $this->recordLabel($record, 'slug');

            $validator = Validator::make($record, [
                'slug' => ['required', 'string', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
                'title' => ['required', 'array'],
                'category' => ['nullable', 'in:'.implode(',', $categories)],
                'published_at' => ['nullable', 'date'],
                'is_featured' => ['nullable', 'boolean'],
            ]);

            if ($validator->fails()) {
                throw ClientContentException::forRecord($file, $label, (string) $validator->errors()->first());
            }

            $attributes = $this->attributes('actualities', $file, $label, $record);

            $plan[] = [
                'label' => $label,
                'keys' => ['slug' => (string) $attributes['slug']],
                'model' => Actuality::where('slug', (string) $attributes['slug'])->first(),
                'attributes' => $attributes,
                'relations' => [],
            ];
        }

        return $plan;
    }

    /**
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyActualities(array $plan): array
    {
        return $this->applyList($plan, fn (array $attributes): Actuality => Actuality::create($attributes));
    }

    /**
     * Planifie les documents téléchargeables (clé d'idempotence : le titre FR).
     *
     * Le binaire est validé ici — nom simple, extension, taille — avant toute
     * écriture : un lot incohérent ne crée ni ligne ni média.
     */
    private function planDocuments(string $path, array $payload): array
    {
        $file = basename($path);
        $directory = dirname($path).'/'.self::DOCUMENT_DIRECTORY;
        $types = array_map(fn (DocumentType $type): string => $type->value, DocumentType::cases());
        $themes = array_map(fn (DocumentTheme $theme): string => $theme->value, DocumentTheme::cases());
        $plan = [];
        $titles = [];

        foreach ($this->records($payload, $file) as $record) {
            $label = $this->recordLabel($record, 'file');

            $validator = Validator::make($record, [
                'file' => ['nullable', 'string', 'max:255'],
                'title' => ['required', 'array'],
                'type' => ['nullable', 'in:'.implode(',', $types)],
                'theme' => ['nullable', 'in:'.implode(',', $themes)],
                'published_at' => ['nullable', 'date'],
            ]);

            if ($validator->fails()) {
                throw ClientContentException::forRecord($file, $label, (string) $validator->errors()->first());
            }

            $attributes = $this->attributes('documents', $file, $label, $record);

            // `file` désigne un binaire : il n'est jamais écrit en colonne (il
            // part dans la collection Spatie `file`), mais il est validé plus bas.
            $attributes = array_diff_key($attributes, ['file' => true]);

            $title = trim((string) ($attributes['title']['fr'] ?? ''));

            if ($title === '') {
                throw ClientContentException::forRecord($file, $label, 'title.fr obligatoire (l\'identité d\'un document est son titre français).');
            }

            if (in_array(Str::lower($title), $titles, true)) {
                throw ClientContentException::forRecord($file, $label, "titre « {$title} » livré deux fois : il sert de clé d'idempotence.");
            }

            $titles[] = Str::lower($title);

            $plan[] = [
                'label' => $title,
                'keys' => ['title' => $title],
                'model' => Document::where('title->fr', $title)->first(),
                'attributes' => $attributes,
                'source' => $this->documentSource($file, $label, $record['file'] ?? null, $directory),
            ];
        }

        return $plan;
    }

    /**
     * Résout le fichier livré. `null` = document sans pièce jointe (brouillon
     * de catalogue) ; sinon le chemin absolu est validé.
     */
    private function documentSource(string $file, string $label, mixed $name, string $directory): ?string
    {
        if (self::isBlankValue($name)) {
            return null;
        }

        if (! is_string($name)) {
            throw ClientContentException::forField($file, $label, 'file', 'nom de fichier attendu.');
        }

        $name = trim($name);

        if ($name !== basename($name) || str_contains($name, '..')) {
            throw ClientContentException::forField($file, $label, 'file', 'nom de fichier simple attendu (aucun chemin, aucun « .. »).');
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (! in_array($extension, self::DOCUMENT_EXTENSIONS, true)) {
            throw ClientContentException::forField($file, $label, 'file', "extension « {$extension} » refusée — attendu : ".implode(', ', self::DOCUMENT_EXTENSIONS).'.');
        }

        $source = rtrim($directory, '/').'/'.$name;

        if (! is_file($source)) {
            throw ClientContentException::forField($file, $label, 'file', "fichier introuvable : {$source}.");
        }

        if (filesize($source) > self::DOCUMENT_MAX_BYTES) {
            throw ClientContentException::forField($file, $label, 'file', 'fichier trop lourd (20 Mo maximum).');
        }

        return $source;
    }

    /**
     * @return array{created:int, filled:int, skipped:int, records:array<string, array{filled:int, skipped:int}>}
     */
    private function applyDocuments(array $plan, bool $dryRun = false): array
    {
        $created = 0;
        $filled = 0;
        $skipped = 0;
        $records = [];
        $medias = [];

        try {
            foreach ($plan as $item) {
                if ($item['model'] === null) {
                    $model = Document::create($item['attributes']);
                    $values = $this->countValues($model, $item['attributes']);
                    $created++;
                    $filled += $values;
                    $records[$item['label']] = ['filled' => $values, 'skipped' => 0];
                } else {
                    $model = $item['model'];
                    $result = $this->fill($model, $item['attributes'], array_keys($item['keys']));
                    $filled += $result['filled'];
                    $skipped += $result['skipped'];
                    $records[$item['label']] = $result;
                }

                // Le fichier n'est attaché qu'une fois : une pièce jointe déjà
                // téléversée dans Filament n'est jamais remplacée.
                if ($item['source'] === null || $model->hasMedia('file')) {
                    continue;
                }

                if ($dryRun) {
                    $filled++;
                    $records[$item['label']]['filled']++;

                    continue;
                }

                $medias[] = $model->addMedia($item['source'])
                    ->preservingOriginal()
                    ->usingFileName(basename($item['source']))
                    ->toMediaCollection('file');

                $filled++;
                $records[$item['label']]['filled']++;
            }
        } catch (Throwable $exception) {
            // Les médias sont écrits hors transaction : une annulation en base
            // laisserait leurs fichiers orphelins sur le disque.
            foreach ($medias as $media) {
                $media->delete();
            }

            throw $exception;
        }

        return ['created' => $created, 'filled' => $filled, 'skipped' => $skipped, 'records' => $records];
    }

    private function filePath(string $directory, string $file): string
    {
        return rtrim($directory, '/').'/'.$file;
    }
}
