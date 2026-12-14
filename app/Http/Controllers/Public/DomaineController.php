<?php

namespace App\Http\Controllers\Public;

use App\Models\Document;
use App\Models\Domain;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Support\Str;

class DomaineController
{
    public function index(string $locale): mixed
    {
        $domaines = Domain::query()
            ->with('projects', fn ($q) => $q->published()->with('partners'))
            ->withCount('projects')
            ->orderBy('position')
            ->get();

        $projetsCount = Project::query()
            ->published()
            ->count();
        $zonesCount = (int) (Setting::query()->first()?->stat_zones ?? 0);

        // Page CMS « domaines » : SEO, héro, compétences transversales et bandeau
        // d'appel à l'action sont éditables dans Filament → Pages du site.
        $pageDomaines = Page::query()->where('slug', 'domaines')->first();

        // ─── S1 — Toute la préparation d'affichage se fait ici, plus dans la vue :
        // une structure prête à afficher par domaine (filtres, période, entités
        // partenaires dédupliquées par id, lignes du bloc « Projets associés »).
        $sections = $domaines->map(function (Domain $d) use ($locale) {
            $projets = $d->projects; // publiés + partenaires (chargés ci-dessus)

            $realises = $projets->filter(fn ($p) => $p->statut_court === 'd')
                ->sortByDesc(fn ($p) => $p->year() ?? 0)
                ->values();
            $aFinancer = $projets->filter(fn ($p) => $p->statut_court === 'w')->values();

            $annees = $realises->map(fn ($p) => $p->year())->filter()->values();

            // ─── S2 — Entités partenaires dédupliquées par ID (jamais de split de
            // chaîne) et filtrées sur le rôle du pivot `project_partner`. Un même
            // partenaire peut légitimement être dans les deux listes.
            $bailleurs = $projets
                ->flatMap(fn ($p) => $p->partners->filter(fn ($part) => ($part->pivot?->role?->value ?? null) === 'funder'))
                ->unique('id')
                ->values();
            $implementeurs = $projets
                ->flatMap(fn ($p) => $p->partners->filter(fn ($part) => ($part->pivot?->role?->value ?? null) === 'implementer'))
                ->unique('id')
                ->values();

            $bailleursLabel = $bailleurs->pluck('name')->filter()->unique()->values()->implode(', ');
            $implementeursLabel = $implementeurs->pluck('name')->filter()->unique()->values()->implode(', ');

            // ─── S3 — Lignes compactes du bloc « Projets associés », lien vers la
            // fiche projet (projets.show) inclus.
            $parcours = $realises->concat($aFinancer)->map(fn (Project $p) => (object) [
                'url'         => route('projets.show', ['locale' => $locale, 'slug' => $p->slug]),
                'titre'       => (string) ($p->getTranslation('title', $locale) ?: $p->getTranslation('title', 'fr')),
                'annee'       => $p->year() ?? '',
                'afinancer'   => $p->statut_court === 'w',
                'funderLabel' => $p->funderLabel($locale),
                'implLabel'   => $p->implementationPartnersLabel($locale),
            ])->values();

            return (object) [
                'domaine'            => $d,
                'nom'                => $d->getTranslation('name', $locale) ?: $d->slug,
                'summary'            => $d->summary($locale),
                'intro'              => $d->getTranslation('intro', $locale)?: '',
                'objectives'         => $d->getTranslation('objectives', $locale)?: '',
                'interventions'      => (array) $d->getTranslation('interventions', $locale) ?? [],
                'formations'         => (array) $d->getTranslation('formations', $locale) ?? [],
                'realises'           => $realises,
                'aFinancer'          => $aFinancer,
                'periode'            => $annees->isEmpty() ? '' : $annees->min().'–'.$annees->max(),
                'bailleurs'          => $bailleurs,
                'implementeurs'      => $implementeurs,
                'bailleursLabel'     => $bailleursLabel,
                'implementeursLabel' => $implementeursLabel,
                'parcours'           => $parcours,
            ];
        })->values();
            // Libellé court du rail pour un domaine (fallback = nom traduit, puis slug).
        $railLabel = static function ($d) use ($locale) {
            $label = config('oaat.domaine_page.rail.'.$d->slug);

            return $label ?: (string) ($d->getTranslation('name', $locale) ?: $d->slug);
        };

        // Pictogramme SVG (design figé dans config), chaîne vide si jamais absent.
        $icone = static fn ($d) => (string) (config('oaat.domaine_page.icons.'.$d->slug) ?? '');

        // Teinte HSL (design figé), défaut 200 si jamais absent.
        $teinte = static fn ($d) => (int) (config('oaat.domaine_page.tints.'.$d->slug) ?? 200);
        // Compétences transversales (page CMS), repli français géré par le modèle.
        $competences = $pageDomaines ? $pageDomaines->competencesFor($locale) : [];

        $compteurs = [
            'domaines' => $domaines->count(),
            'projets'  => (int) $projetsCount,
            'zones'    => (int) $zonesCount,
        ];

        return view('pages.domaines-index', [
            'domaines'     => $domaines,
            'sections'     => $sections,
            'competences'  => $competences,
            'projetsCount' => $projetsCount,
            'zonesCount'   => $zonesCount,
            'pageDomaines' => $pageDomaines,
            'locale'       => $locale,
            'railLabel'    => $railLabel,
            'icone'    => $icone,
            'teinte'    => $teinte,
            'compteurs'    => $compteurs,
        ]);
    }


    /**
     * Fiche publique d'un domaine d'intervention.
     *
     * PATTERNS §15 — squelette type :
     *   1. Données de base        2. Familles de la maquette (réalisés / à financer)
     *   3. Période d'activité      4. Partenaires dédupliqués
     *   5. Compteurs               6. Lignes & bloc « Projet à financer »
     *   7. Documents récents       8. Autres domaines     9. Rendu
     *
     * @see resources/views/pages/domaines-show.blade.php
     */
    public function show(string $locale, string $slug): mixed
    {
        // ── 1. Données de base ──────────────────────────────────────────────
        $domaine = Domain::query()
            ->where('slug', $slug)
            ->with('projects', fn ($q) => $q->published()->with('partners')->latest('published_at'))
            ->firstOrFail();

        $bodyHtml = $domaine->bodyHtml($locale);
        
        $settings     = Setting::current();
        $pageDomaines = Page::query()->where('slug', 'domaines')->first();

        $projets = $domaine->projects;

        // ── 2. Familles de la maquette : « d » = réalisés/en cours, « w » = à financer ──
        $realises = $projets
            ->filter(fn (Project $p) => $p->statut_court === 'd')
            ->sortByDesc(fn (Project $p) => $p->year() ?? 0)
            ->values();

        $aFinancer = $projets
            ->filter(fn (Project $p) => $p->statut_court === 'w')
            ->sortByDesc(fn (Project $p) => $p->year() ?? 0)
            ->values();

        // ── 3. Période d'activité du domaine (min–max des années) ────────────
        $annees = $realises->concat($aFinancer)
            ->map(fn (Project $p) => $p->year())
            ->filter()
            ->values();

        $periode = $annees->isEmpty() ? '' : $annees->min().'–'.$annees->max();

        // ── 4. Entités partenaires dédupliquées par ID (jamais de split de chaîne) :
        // un même partenaire peut être bailleur d'un projet et exécutant d'un autre.
        $partenaires = $projets
            ->flatMap(fn (Project $p) => $p->partners)
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->map(fn (Partner $part) => (object) [
                'nom'       => (string) $part->name,
                'initiales' => Str::upper(Str::substr((string) $part->name, 0, 4)),
                'url'       => route('partenaires', ['locale' => $locale]).'#r-'.Str::slug((string) $part->name),
            ]);

        // ── 5. Compteurs de la fiche (PATTERNS §9 — jamais de count() dans la vue) ──
        $compteurs = [
            'realises'       => $realises->count(),
            'a_financer'     => $aFinancer->count(),
            'partenaires'    => $partenaires->count(),
            'premier_projet' => $annees->isEmpty() ? null : (int) $annees->min(),
        ];

        // ── 6. Lignes « Projets réalisés » (année, titre, méta, lien vers la fiche) ──
        $realisations = $realises->map(fn (Project $p) => (object) [
            'url'   => route('projets.show', ['locale' => $locale, 'slug' => $p->slug]),
            'annee' => $p->year() ?? '',
            'titre' => (string) ($p->getTranslation('title', $locale) ?: $p->getTranslation('title', 'fr')),
            'meta'  => collect([
                $p->funderLabel($locale),
                $p->budgetLabel($locale),
                $p->beneficiariesLabel($locale),
            ])->reject(fn ($v) => $v === '' || $v === '—')->implode(' · '),
        ])->values();

        // ── 7. « Projet à financer » mis en avant (le plus récent) ───────────
        $projetFinance = null;
        if ($projetAF = $aFinancer->first()) {
            $projetFinance = (object) [
                'url'           => route('projets.show', ['locale' => $locale, 'slug' => $projetAF->slug]),
                'titre'         => (string) ($projetAF->getTranslation('title', $locale) ?: $projetAF->getTranslation('title', 'fr')),
                'description'   => (string) ($projetAF->getTranslation('objectives', $locale) ?: $projetAF->getTranslation('objectives', 'fr')),
                'budget'        => $projetAF->budgetLabel($locale),
                'duree'         => $projetAF->durationLabel($locale),
                'beneficiaires' => $projetAF->beneficiariesLabel($locale),
                'bailleurs'     => $projetAF->funderLabel($locale),
            ];
        }

        // ── 8. Documents récents — aucun lien domaine en base : on sert les trois
        // derniers documents publiés (« Documents du domaine » de la maquette).
        $documents = Document::query()
            ->published()
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(function (Document $d) use ($locale) {
                $media = $d->getFirstMedia('file');
                $size  = (int) ($media?->size ?? 0);

                return (object) [
                    'type'   => $d->type?->getLabelFor($locale) ?? '',
                    'titre'  => (string) ($d->getTranslation('title', $locale) ?: $d->getTranslation('title', 'fr')),
                    'format' => $media ? strtoupper(pathinfo($media->file_name, PATHINFO_EXTENSION)) : 'PDF',
                    'taille' => $size > 0
                        ? ($size >= 1048576
                            ? number_format($size / 1048576, 1, $locale === 'en' ? '.' : ',', ' ').($locale === 'en' ? ' MB' : ' Mo')
                            : number_format($size / 1024, 0, $locale === 'en' ? '.' : ',', ' ').($locale === 'en' ? ' KB' : ' Ko'))
                        : '',
                    'url'    => $media?->getUrl() ?? '',
                ];
            });

        // ── 9. Autres domaines (rail « Autres domaines d'intervention ») ─────
        $autresDomaines = Domain::query()
            ->whereKeyNot($domaine->getKey())
            ->orderBy('position')
            ->get()
            ->map(fn (Domain $d) => (object) [
                'nom'   => (string) ($d->getTranslation('name', $locale) ?: $d->slug),
                'url'   => route('domaines.index', ['locale' => $locale]).'#'.$d->slug,
                'icone' => (string) (config('oaat.domaine_page.icons.'.$d->slug) ?? ''),
            ]);

        // ── 10. Textes éditoriaux (repli FR géré par le modèle) + teinte figée ──
        $nom           = (string) ($domaine->getTranslation('name', $locale) ?: $domaine->slug);
        $summary       = $domaine->summary($locale);
        $objectives    = (string) ($domaine->getTranslation('objectives', $locale) ?: '');
        $interventions = (array) ($domaine->getTranslation('interventions', $locale) ?? []);
        $teinte        = (int) (config('oaat.domaine_page.tints.'.$domaine->slug) ?? 200);


        
        // ── 11. Rendu ────────────────────────────────────────────────────────
        return view('pages.domaines-show', compact(
            'locale', 'settings', 'pageDomaines', 'domaine',
            'nom', 'summary', 'objectives', 'interventions',
            'compteurs', 'periode', 'realisations', 'projetFinance',
            'partenaires', 'documents', 'autresDomaines', 'teinte','bodyHtml',
        ));
    }
}
