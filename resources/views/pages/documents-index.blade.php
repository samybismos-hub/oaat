{{--
    pages/documents-index.blade.php — Page « Documents & publications ».
    ───────────────────────────────────────────────────────────────────────────
    Assemble les partials _hero_simple, _documents_filters, _documents_feed.
    Le JS (oaat.js §29) est poussé dans la stack `scripts`.
    Contrat DOM : cf. Implémentation_Doc.md §3.

    Variables (depuis DocumentController@index) :
        $documents  Collection(Document) — publiés, triés par date desc
        $categories array[{value, label, labelEn, count}] — DocumentType cases
        $compteurs  ['total' => int, 'years' => int, 'annee_debut' => ?int, 'annee_fin' => ?int]
        $years      Collection d'années (triées)
        $settings   Setting::current()
        $page       Page|? — slug 'documents'
        $locale     string

    Contrats DOM (JS §29) :
        #feed     Grille/tableau des documents
        #tt       Tabs des catégories (DocumentType)
        #q        Champ de recherche
        #so       Select de tri (rec, az)
        #dpg      Pagination
        #dl       Commutation grille/tableau
        #em       État vide
        #rc       Compteur
--}}
@php
    $locale ??= 'fr';
    $t = fn($fr, $en) => $locale === 'en' ? $en : $fr;
@endphp

@extends('layouts.app')

@section('meta_title')
    {{ $page?->seoTitle($locale) ?: $t('Documents — OAAT', 'Documents — OAAT') }}
@endsection

@section('meta_description')
    {{ $page?->seoDescription($locale) ?: $t(
        "Rapports, attestations, études et documents officiels de l'OAAT en RD Congo.",
        'Reports, certificates, studies and official documents of OAAT in DR Congo.',
    ) }}
@endsection

@section('content')

    {{-- ═══════ HÉRO : titre, compteurs ══════════════════════════════════════ --}}
    @include('partials._hero_simple', [
        'page'   => $page,
        'crumb'  => $t('Documents', 'Documents'),
        'stats'  => [
            ['valeur' => $compteurs['total'] ?? 0, 'fr' => 'documents', 'en' => 'documents'],
            ['valeur' => $compteurs['years'] ?? 0, 'fr' => 'ans de parution', 'en' => 'years of publication'],
        ],
        'locale' => $locale,
        't'      => $t,
    ])

    {{-- ═══════ CORPS : place holder (Phase 3 — partial _documents_feed) ═══ --}}
    <section id="feed" class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-24">
        <p class="text-ink/60 text-center">{{ $t('Chargement des documents…', 'Loading documents…') }}</p>
    </section>

    {{-- Champ invisible pour la copie de lien (JS §18) --}}
    <input id="cpi" class="sr-only" tabindex="-1" aria-hidden="true" readonly>

@stop

@push('scripts')
    <script src="{{ asset('js/oaat.js') }}" defer></script>
@endpush