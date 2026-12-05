{{--
    pages/partenaires.blade.php — Page « Partenaires » (liste des partenaires OAAT).
    ──────────────────────────────────────────────────────────────────────────────
    Données préparées par PartenaireController@index :
        $page                  ?Page — page CMS slug=partenaires (hero, SEO, titre)
        $partenaires           Collection<Partner> — triés par name, avec projects eager-chargés
        $compteurs             array — total, projets, types
        $categoriesCompteurs   array<string, int> — compteur par catégorie
        $statsPart             array<int, array> — stats (projets, années, budget) par partenaire
        $perPage               int — nb partenaires par page
        $totalPages            int — nb total de pages
        $maxProjectsListed     int — nb max de projets listés par partenaire
        $periode               string — période d'activité globale (ex. « 1995–2024 »)
        $locale                string

    Partials utilisés :
        _partenaires_hero      (locale, compteurs, periode, page)
        _partenaires_stats     (stats, locale)
        _partenaires_profils   (locale, partenaires, compteurs, categoriesCompteurs, statsPart, perPage, totalPages, maxProjectsListed)
        _partenaires_cta       (locale, t)
        _partenaires_contact   (locale, t)

    Contrats DOM (JS §27-28) :
        #gr         grille des cartes partenaires .pc
        #pt         tablist (filtres catégorie)
        #q          input recherche
        #rc         compteur résultats
        #rr         texte « Affichage de X–Y sur N »
        #em         état vide
        #pgn        pagination (#pp, .pn, #pnx)
        #lng        sélecteur de langue
        [data-en]   traduction inline
        [data-en-ph] placeholder traduction
--}}
@php
    $locale ??= 'fr';
    $t = fn($fr, $en) => $locale === 'en' ? $en : $fr;
@endphp

@extends('layouts.app')

@section('meta_title')

    {{ $page?->seoTitle($locale)  ?:  $t('Partenaires', 'Partners') }}
@endsection

@section('meta_description')
    {{ $page?->seoDescription($locale) ?: $t("Les partenaires de l'OAAT : agences des Nations Unies, bailleurs, ONG et institutions locales, projets menés ensemble depuis 1994, et façons de devenir partenaire.",
          "OAAT's partners: United Nations agencies, funders, NGOs and local institutions, projects carried out together since 1994, and ways to become a partner.") }}
@endsection

@section('content')

    {{-- H?RO : fil d'Ariane, badge, titre, description --}}
    @include('partials._partenaires_hero', [
        'locale' => $locale,
        'compteurs' => $compteurs,
        'periode' => $periode,
        'page' => $page
        ])

    {{-- CHIFFRES CL?S --}}
    @include('partials._partenaires_stats', [
        'stats'  => [
            ['valeur' => $compteurs['total'] ?? 0,   'fr' => 'Partenaires présentés',          'en' => 'partners featured'],
            ['valeur' => $compteurs['projets'] ?? 0, 'fr' => 'Projets réalisés ensemble',  'en' => 'Projects carried out together'],
            ['valeur' => $compteurs['types'] ?? 0,      'fr' => 'Types de partenaires',           'en' => 'Types of partners'],
        ],
        'locale' => $locale,
        ])

    {{-- PROFILS + FILTRES + CARTES + PAGINATION --}}
    @include('partials._partenaires_profils', [
        'locale'                => $locale,
        't'                     => $t,
        'partenaires'           => $partenaires,
        'compteurs'             => $compteurs,
        'categories'            => $categories,
        'categoriesCompteurs'   => $categoriesCompteurs,
        'statsPart'             => $statsPart,
        'perPage'               => $perPage,
        'totalPages'            => $totalPages,
        'maxProjectsListed'     => $maxProjectsListed,
    ])

    {{-- CTA : Devenir partenaire  --}}
    @include('partials._partenaires_cta', ['locale' => $locale, 't' => $t])

    {{-- CONTACT DIRECT --}}
    @include('partials._partenaires_contact', ['locale' => $locale, 't' => $t])

@stop

@push('scripts')
    <script src="{{ asset('js/oaat.js') }}"></script>
@endpush


