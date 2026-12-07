<?php

namespace App\Http\Controllers\Public;

use App\Enums\DocumentTheme;
use App\Enums\DocumentType;
use App\Enums\ProjectStatus;
use App\Models\Document;
use App\Models\Page;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Contrôleur de la page publique Documents.
 *
 * PATTERNS §15 — squelette type :
 *   1. Données de base         2. Catégories + thèmes (compteurs SQL)
 *   3. Années + compteurs      4. Pré-calculs par document
 *   4bis. Formats du héro      4ter. Cartes « Autres ressources »
 *   5. Rendu
 *
 * @see resources/views/pages/documents-index.blade.php
 */
class DocumentController
{
    public function index(string $locale): mixed
    {
        // ── 1. Données de base ──────────────────────────────────────────────
        $settings = Setting::current();
        $page = Page::query()->where('slug', 'documents')->first();

        $documents = Document::query()
            ->published()
            ->latest('published_at')
            ->get();

        // ── 2. Catégories (DocumentType) avec compteurs SQL (PATTERNS §9) ───
        // 2a. Initialisation : toutes les catégories à zéro
        $categoriesCompteurs = [];
        foreach (DocumentType::cases() as $cat) {
            $categoriesCompteurs[$cat->value] = 0;
        }

        // 2b. Vrais compteurs depuis la base (boucle explicite, cast int)
        foreach (Document::query()
            ->published()
            ->selectRaw("type, count(*) as cnt")
            ->whereNotNull('type')
            ->groupBy('type')
            ->get() as $item) {
            $categoriesCompteurs[$item->type->value] = (int) $item->cnt;
        }

        // 2c. Tableau prêt pour la vue (value, label, labelEn, count)
        $categories = [];
        foreach (DocumentType::cases() as $cat) {
            $categories[] = [
                'value'   => $cat->value,
                'label'   => $cat->getLabelFor($locale),
                'labelEn' => $cat->getLabelFor('en'),
                'count'   => $categoriesCompteurs[$cat->value] ?? 0,
            ];
        }

        // ── 2bis. Thèmes (DocumentTheme) avec compteurs SQL (PATTERNS §9) ───
        $themesCompteurs = [];
        foreach (DocumentTheme::cases() as $th) {
            $themesCompteurs[$th->value] = 0;
        }

        foreach (Document::query()
            ->published()
            ->selectRaw("theme, count(*) as cnt")
            ->whereNotNull('theme')
            ->groupBy('theme')
            ->get() as $item) {
            $themesCompteurs[$item->theme->value] = (int) $item->cnt;
        }

        $themes = [];
        foreach (DocumentTheme::cases() as $th) {
            $themes[] = [
                'value'   => $th->value,
                'label'   => $th->getLabelFor($locale),
                'labelEn' => $th->getLabelFor('en'),
                'count'   => $themesCompteurs[$th->value] ?? 0,
            ];
        }

        // ── 3. Années + compteurs globaux ───────────────────────────────────
        $years = $documents
            ->pluck('published_at')
            ->map(fn ($d) => $d?->year)
            ->filter()
            ->unique()
            ->sort();

        $compteurs = [
            'total'       => $documents->count(),
            'years'       => $years->count(),
            'annee_debut' => $years->first() ?? null,
            'annee_fin'   => $years->last() ?? null,
        ];

        // Config pagination (PATTERNS §19.3 — aucun nombre de pages en dur)
        $perPage    = (int) config('oaat.documents.per_page', 9);
        $totalPages = max(1, (int) ceil(($compteurs['total'] ?? 0) / $perPage));

        // ── 4. Pré-calculs par document (la vue ne calcule rien) ────────────
        foreach ($documents as $d) {
            // Titres localisés (avec repli — PATTERNS §5)
            $titleFr = $d->getTranslation('title', 'fr')
                ?: $d->getTranslation('title', 'en') ?: '';
            $titleEn = $d->getTranslation('title', 'en')
                ?: $d->getTranslation('title', 'fr') ?: '';

            // Libellés de la nature (type) et du thème
            $typeLabel = $d->type?->getLabelFor($locale) ?? '';
            $typeLabelEn = $d->type?->getLabelFor('en') ?? '';
            $themeLabel = $d->theme?->getLabelFor($locale) ?? '';
            $themeLabelEn = $d->theme?->getLabelFor('en') ?? '';

            // Valeurs brutes + libellés prêts pour les data-* / l'affichage
            $d->typeValue = $d->type?->value ?? '';
            $d->typeLabel = $typeLabel;
            $d->themeValue = $d->theme?->value ?? '';
            $d->themeLabel = $themeLabel;

            // Titre de tri A–Z (normalisé sans accent) → data-title (JS §29)
            $d->titleSlug = Str::lower(Str::ascii($locale === 'en' ? $titleEn : $titleFr));

            // Texte recherchable pour data-q (JS §29) : normalisé sans accent
            // (Str::ascii) pour coïncider avec la normalisation nz() du client.
            $d->searchableText = Str::lower(Str::ascii(implode(' ', array_filter([
                $titleFr, $titleEn, $typeLabel, $typeLabelEn, $themeLabel, $themeLabelEn,
            ]))));

            // Informations sur le fichier (collection Spatie media)
            $media = $d->getFirstMedia('file');
            $d->file_url = $media?->getUrl() ?? '';
            $d->file_format = $media?->mime_type ?: 'application/pdf';
            $d->file_size = $media?->size ?? 0; // octets
            $d->file_name = $media?->file_name ?? '';
            $d->file_extension = $media ? strtolower(pathinfo($media->file_name, PATHINFO_EXTENSION)) : 'pdf';

            // Année d'affichage (depuis published_at)
            $d->display_year = $d->published_at?->year;

            // Libellés prêts pour la vue (PATTERNS §2 : la vue ne calcule rien)
            $d->file_format_label = strtoupper($d->file_extension);
            $d->file_size_label = $d->file_size > 0
                ? ($d->file_size >= 1048576
                    ? number_format($d->file_size / 1048576, 1, $locale === 'en' ? '.' : ',', ' ')
                        . ($locale === 'en' ? ' MB' : ' Mo')
                    : number_format($d->file_size / 1024, 0, $locale === 'en' ? '.' : ',', ' ')
                        . ($locale === 'en' ? ' KB' : ' Ko'))
                : '';

            // Date localisée (locale portée par l'instance Carbon : mois FR/EN)
            $d->published_label = $d->published_at?->locale($locale)->isoFormat('MMMM YYYY');
        }

        // ── 4bis. Formats réellement présents (ligne d'aperçu du héro) ──────
        // La maquette annonce « PDF, RTF, JPG » : on affiche à la place les
        // extensions réellement présentes, dans l'ordre des documents.
        $formatsLabel = $documents
            ->pluck('file_extension')
            ->filter()
            ->map(fn ($ext) => strtoupper((string) $ext))
            ->unique()
            ->implode(', ');

        // ── 4ter. Cartes « Autres ressources » (bas de page) ────────────────
        // Un seul comptage SQL groupé par statut (PATTERNS §9). « réalisés »
        // regroupe les projets terminés et en cours, comme la page Projets.
        $projetsParStatut = [];
        foreach (Project::query()
            ->published()
            ->selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->get() as $item) {
            if ($item->status !== null) {
                $projetsParStatut[$item->status->value] = (int) $item->cnt;
            }
        }

        $compteursProjets = [
            'total'      => array_sum($projetsParStatut),
            'realises'   => ($projetsParStatut[ProjectStatus::Completed->value] ?? 0)
                + ($projetsParStatut[ProjectStatus::Ongoing->value] ?? 0),
            'a_financer' => $projetsParStatut[ProjectStatus::AwaitingFunding->value] ?? 0,
        ];
        // ── 5. Rendu ────────────────────────────────────────────────────────
        return view('pages.documents-index', compact(
            'locale', 'settings', 'page',
            'documents', 'categories', 'themes', 'compteurs', 'years',
            'perPage', 'totalPages', 'formatsLabel', 'compteursProjets',
        ));
    }
}