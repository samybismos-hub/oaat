<?php

namespace App\Http\Controllers\Public;

use App\Enums\PartnerCategory;
use App\Enums\PartnerRole;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Contrôleur de la page publique Partenaires.
 *
 * PATTERNS §15 — squelette type :
 *   1. Données de base         2. Agrégats SQL
 *   3. Stats par partenaire    4. Config pagination
 *   5. Période d'activité      6. Rendu
 *
 * @see resources/views/pages/partenaires.blade.php
 */
class PartenaireController
{
    public function index(string $locale): mixed
    {
        // ── 1. Données de base ───────────────────────────────────────────
        $settings = Setting::current();

        $partenaires = Partner::query()
            ->orderBy('name')
            ->with([
                'projects' => fn (BelongsToMany $q) => $q->published()
                    ->orderBy('start_date', 'desc'),
            ])
            ->get();

        // ── 2. Agrégats SQL (PATTERNS §9 — jamais de count() dans la vue) ──
        $compteurs = [
            'total'   => Partner::query()->count(),
            'projets' => Project::query()->published()
                ->whereHas('partners')
                ->count(),
            'types'   => count(PartnerRole::cases()),
        ];

        // Catégories avec compteur → $categoriesCompteurs['un'] = 12
        // 1. On initialise TOUTES les catégories à zéro (même sans partenaire)
        $categoriesCompteurs = [];
        foreach (PartnerCategory::cases() as $cat) {
            $categoriesCompteurs[$cat->value] = 0;
        }

        // 2. On remplit avec les vrais compteurs depuis la base
        //    Boucle explicite (pas de keyBy) : lisible, cast int garanti.
        foreach (Partner::query()
            ->selectRaw("category, count(*) as cnt")
            ->whereNotNull('category')
            ->groupBy('category')
            ->get() as $item) {
                $categoriesCompteurs[$item->category->value] = (int) $item->cnt;
            }

        // ── 3. Stats par partenaire (PATTERNS §2 : la vue ne calcule rien) ──
        $statsPart = [];
        foreach ($partenaires as $p) {
            $projets = $p->projects ?? collect();
            $cntProjets = count($projets);

            // Années des projets (Project::year())
            $years = $projets->map(fn ($pr): ?int => $pr->year())->filter();
            $minYear = $years->isNotEmpty() ? $years->min() : null;
            $maxYear = $years->isNotEmpty() ? $years->max() : null;

            // Budget total cumulé
            $budgetSum = (float) $projets->reduce(
                fn (float $sum, $pr): float => $sum + (float) ($pr->budget_amount ?? 0),
                0.0,
            );

            // Libellé formaté du budget (selon la langue)
            $budgetLabel = $budgetSum > 0
                ? ($locale === 'en'
                    ? number_format($budgetSum, 0, '.', ',') . ' USD'
                    : number_format($budgetSum, 0, ',', ' ') . ' USD')
                : '—';

            $statsPart[$p->id] = [
                'projets'     => $cntProjets,
                'annee_min'   => $minYear,
                'annee_max'   => $maxYear,
                'periode'     => $minYear && $maxYear
                    ? $minYear . '–' . $maxYear
                    : '—',
                'budget'      => $budgetSum,
                'budgetLabel' => $budgetLabel,
            ];
        }

        // ── 4. Config pagination ────────────────────────────────────────
        $perPage           = (int) config('oaat.partenaires.per_page', 2);
        $totalPages        = max(1, (int) ceil(($compteurs['total'] ?? 0) / $perPage));
        $maxProjectsListed = (int) config('oaat.partenaires.max_projects_listed', 3);

        // ── 5. Période d'activité globale ───────────────────────────────
        $dates = Project::query()->published()
            ->whereHas('partners')
            ->selectRaw('MIN(start_date) as min_date, MAX(end_date) as max_date')
            ->first();

        $periode = $dates?->min_date && $dates?->max_date
            ? Carbon::parse($dates->min_date)->format('Y')
              . '–' . Carbon::parse($dates->max_date)->format('Y')
            : Carbon::parse(config('oaat.founded_at'))->format('Y') . '–' . now()->format('Y');

        // ── 6. Rendu ───────────────────────────────────────────────────┐
        //    compact() injecte toutes les variables nommées dans la vue  │
        //    sous leur propre nom.                                      │
        // ───────────────────────────────────────────────────────────────┘
        return view('pages.partenaires', compact(
            'locale', 'settings',
            'partenaires', 'compteurs', 'categoriesCompteurs',
            'statsPart',
            'perPage', 'totalPages', 'maxProjectsListed',
            'periode',
        ));
    }
}
