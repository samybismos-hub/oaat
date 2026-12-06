{{--
    pages/documents-index.blade.php — Page « Documents & publications ».
    ───────────────────────────────────────────────────────────────────────────
    Assemble les partials _hero_simple, _documents_filters, _documents_feed.
    Le JS (oaat.js §29) est poussé dans la stack `scripts`.
    Contrat DOM : cf. Implémentation_Doc.md §3.

    Variables (depuis DocumentController@index) :
        $documents   Collection(Document) — publiés, triés par date desc
        $categories  array[{value, label, labelEn, count}] — DocumentType cases
        $themes      array[{value, label, labelEn, count}] — DocumentTheme cases
        $compteurs   ['total' => int, 'years' => int, 'annee_debut' => ?int, 'annee_fin' => ?int]
        $years       Collection d'années (triées)
        $perPage     int — taille de page (config oaat.documents.per_page)
        $totalPages  int — nombre de pages (calculé contrôleur)
        $settings    Setting::current()
        $page        Page|? — slug 'documents'
        $locale      string

    Contrats DOM (JS §29) :
        #sf      conteneur des filtres + liste
        #sn/#tt  onglets de catégories (DocumentType) + compteur .cnt
        #liste   section outils + liste
        #q       champ de recherche
        #th      select thème (DocumentTheme)
        #rs      bouton réinitialiser (révélé par le JS)
        #rc      compteur de résultats
        #so      select de tri (rec, az, type, big)
        .vb      bascule grille/tableau (data-v)
        #dl      grille/tableau (data-view, data-ps)
        .th      en-tête de tableau
        #em      état vide (+ .emc)
        #dpg     pagination (#dpr, #dpp, .dpn[data-p], #dpx)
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

    {{-- ═══════ CORPS : onglets catégories (#sn) + outils & liste (#liste) ═══ --}}
    <div id="sf">
        

        {{-- Onglets de catégories (barre sticky #sn / #tt) --}}
        @include('partials._documents_filters', [
            'categories' => $categories,
            'compteurs'  => $compteurs,
            'locale'     => $locale,
        ])

        {{-- Outils, grille/tableau (#dl), état vide (#em), pagination (#dpg) --}}
        @include('partials._documents_feed', [
            'documents'  => $documents,
            'themes'     => $themes,
            'compteurs'  => $compteurs,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
            'locale'     => $locale,
        ])


    </div>

    {{-- Champ invisible pour la copie de lien (JS §18) --}}
    <input id="cpi" class="sr-only" tabindex="-1" aria-hidden="true" readonly>

@stop

@push('scripts')
    <script src="{{ asset('js/oaat.js') }}" defer></script>
@endpush