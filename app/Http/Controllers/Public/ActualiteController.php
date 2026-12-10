<?php

namespace App\Http\Controllers\Public;

use App\Enums\ActualityCategory;
use App\Models\Actuality;
use App\Models\Setting;
use App\Models\Page;

class ActualiteController
{
    public function index(string $locale): mixed
    {
        $settings = Setting::current();
        $page = Page::query()->where('slug', 'actualites')->first();

        $actualites = Actuality::query()
            ->published()
            ->latest('published_at')
            ->get();

        $categories = ActualityCategory::cases();

        $years = $actualites
            ->pluck('published_at')
            ->map(fn ($d) => $d?->year)
            ->filter(fn ($y) => $y !== null)
            ->unique()
            ->sort();

        $compteurs = [
            'articles'    => $actualites->count(),
            'years'       => $years->count(),
            'annee_debut' => $years->first() ?? null,
            'annee_fin'   => $years->last() ?? null
        ];

        return view('pages.actualites-index', compact(
            'actualites', 'categories', 'years', 'compteurs','page', 'settings', 'locale'
        ));
    }

    /**
     * Fiche publique d'une actualité (page « actualites.show »).
     *
     * Prépare toutes les données prêtes à afficher de la page :
     *   - $actualite : l'article ciblé par le slug de l'URL (404 si introuvable) ;
     *   - $related   : les 3 actualités publiées les plus récentes, hors article
     *                  courant, pour le bloc « À lire aussi » (aucune contrainte
     *                  de catégorie : les cartes de la maquette sont variées) ;
     *   - $settings  : coordonnées / logo pour la topbar, le header et le footer ;
     *   - $locale    : 'fr' | 'en'.
     */
    public function show(string $locale, string $slug): mixed
{
    $settings = Setting::current();

    // Texte institutionnel de l'encadré « À propos de l'OAAT » : la page
    // Organisation, déjà éditable dans l'administration, sert de source unique.
    $pageOrganisation = Page::query()->where('slug', 'organisation')->first();

    $actualite = Actuality::query()
        ->where('slug', $slug)
        ->firstOrFail();

    $related = Actuality::query()
        ->published()
        ->whereKeyNot($actualite->getKey())
        ->latest('published_at')
        ->limit(3)
        ->get();

    // ─── Textes prêts à afficher (repli FR, PATTERNS §5) ─────────────────
    $titre      = $actualite->getTranslation('title', $locale) ?: $actualite->getTranslation('title', 'fr');
    $resume     = $actualite->summary($locale) ?: $actualite->summary('fr');
    $corps      = $actualite->getTranslation('body', $locale) ?: $actualite->getTranslation('body', 'fr');
    $catLabel   = $actualite->category?->getLabelFor($locale) ?? '';
    $couverture = $actualite->getFirstMediaUrl('cover', 'hero');
    $publie     = $actualite->published_at;
    $dateLabel  = $publie?->locale($locale)->translatedFormat('j F Y') ?? '';

    // Photo : légende et crédit saisis dans l'administration.
    $legende = $actualite->photoCaptionLabel($locale);
    $credit  = $actualite->photoCreditLabel($locale);

    // Encadré « À propos » : premier paragraphe de la page Organisation.
    $apropos = $pageOrganisation?->introText($locale) ?? '';

    // Temps de lecture estimé (≈200 mots/minute) — calculé ici, jamais en vue (§2/§9).
    $lectureMin = max(1, (int) ceil(str_word_count(strip_tags((string) $corps)) / 200));

    // Type Open Graph propre à un article (le layout retombe sur « website »).
    $ogType = 'article';

    // Données structurées Schema.org (NewsArticle) — réutilise $titre / $resume.
    $donneesStructurees = [
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => $titre,
        'inLanguage' => $locale,
        'datePublished' => $actualite->published_at?->toDateString(),
        'author' => ['@type' => 'Organization', 'name' => 'OAAT'],
        'publisher' => [
            '@type' => 'Organization',
            'name' => "Organisation Africaine pour l'Aménagement des Territoires",
            'alternateName' => 'OAAT',
        ],
        'description' => trim(strip_tags((string) $resume)),
    ];

    return view('pages.actualites-show', compact(
        'actualite', 'related', 'settings', 'locale', 'donneesStructurees', 'ogType',
        'titre', 'resume', 'corps', 'catLabel', 'couverture', 'publie', 'dateLabel',
        'legende', 'credit', 'apropos', 'lectureMin'
    ));
}

}
