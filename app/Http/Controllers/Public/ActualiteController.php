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

    public function show(string $locale, string $slug): mixed
    {
        $actualite = Actuality::query()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('pages.actualites-show', [
            'actualite' => $actualite,
            'locale'    => $locale,
        ]);
    }
}
