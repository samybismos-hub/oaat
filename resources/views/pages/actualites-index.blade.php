{{--
    pages/actualites-index.blade.php — Page « Actualités » (liste complète).
    ───────────────────────────────────────────────────────────────────────────
    Assemble 4 partials : _actualites_hero, _actualites_filters, _actualites_feed, _actualites_callTo.
    La newsletter (JS §25) n'est pas intégrée (l'utilisateur a choisi de ne pas
    l'inclure). Le champ #cpi pour la copie de lien est présent (JS §18).

    Variables (depuis ActualiteController@index) :
        $actualites  Collection<Actuality> — publiées, triées par date desc
        $categories  ActualityCategory::cases()
        $years       Collection d'années (triées)
        $compteurs   ['articles' => int, 'years' => int, 'annee_debut' => ?int]
        $settings    Setting::current()
        $locale      string
        $page

    Contrats DOM :
        #cpi    <input> invisible pour la copie de lien (JS §18)
        #feed   id, #une, .yg, article[data-cat][data-q], #aN (JS §26)
        #ct     tablist, #q search, #rc compteur (JS §26)
--}}
@php
    $locale ??= 'fr';
    $t = fn($fr, $en) => $locale === 'en' ? $en : $fr;
@endphp

@extends('layouts.app')

@section('meta_title')
    {{ $page?->seoTitle($locale) ?: $t('Actualités — OAAT', 'News — OAAT') }}
@endsection

@section('meta_description')
    {{ $page?->seoDescription($locale) ?: $t("Réalisations, partenariats et événements : l'action de l'OAAT à l'Est de la RD Congo, de 1995 à aujourd'hui.",
          'Achievements, partnerships and events: OAAT\'s work in eastern DR Congo, from 1995 to today.') }}
@endsection

@section('content')

    {{-- ═══════ HÉRO : titre, compteurs, contact presse ═══════════════════════ --}}
    @include('partials._actualites_hero', [
        'compteurs' => $compteurs,
        'years'     => $years,
        'settings'  => $settings,
        'locale'    => $locale,
        'page'      => $page
    ])

    {{-- ═══════ BARRE DE FILTRES (sticky) : catégories + recherche ═══════════ --}}
    @include('partials._actualites_filters', [
        'categories' => $categories,
        'actualites' => $actualites,
        'locale'     => $locale,
    ])

    {{-- ═══════ FLUX D'ARTICLES : une + groupes années ═══════════════════════ --}}
    @include('partials._actualites_feed', [
        'actualites' => $actualites,
        'locale'     => $locale,
    ])
    @include('partials._actualites_callTo', [
        'locale'   => $locale,
        'settings' => $settings,
    ])

    {{-- Champ invisible pour la copie de lien (JS §18) --}}
    <input id="cpi" class="sr-only" tabindex="-1" aria-hidden="true" readonly>

@stop

@push('scripts')
    <script src="{{ asset('js/oaat.js') }}" defer></script>
@endpush
