<?php

namespace App\Http\Controllers\Public;

use App\Enums\PartnerCategory;
use App\Enums\PartnerRole;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Support\Carbon;

class PartenaireController
{
    public function index(string $locale): mixed
    {
        $settings    = Setting::current();
        $partenaires = Partner::query()
            ->orderBy('name')
            ->get();

        // Compteurs — PATTERNS §9 : toujours en SQL
        $compteurs = [
            'total'   => Partner::query()->count(),
            'projets' => Project::query()->published()->whereHas('partners')->count(),
            'types'   => count(PartnerRole::cases()),
        ];

        // Détail par catégorie pour les onglets de filtre du partial profils
        $categoriesCompteurs = Partner::query()
            ->selectRaw("category, count(*) as cnt")
            ->whereNotNull('category')
            ->groupBy('category')
            ->get()
            ->keyBy(fn ($item) => $item->category, fn ($item) => (int) $item->cnt);

        // Période d'activité — Implementation_Partenaires.md §7.1
        $dates = Project::query()->published()
            ->whereHas('partners')
            ->selectRaw('MIN(start_date) as min_date, MAX(end_date) as max_date')
            ->first();

        $periode = $dates?->min_date && $dates?->max_date
            ? Carbon::parse($dates->min_date)->format('Y') . '–' . Carbon::parse($dates->max_date)->format('Y')
            : '1995–' . now()->format('Y');

        return view('pages.partenaires', compact(
            'partenaires', 'locale', 'settings', 'compteurs', 'periode', 'categoriesCompteurs'
        ));
    }
}