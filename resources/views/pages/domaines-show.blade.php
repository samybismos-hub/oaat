{{--
    pages/domaines-show.blade.php — Fiche publique d'un domaine d'intervention.
    ────────────────────────────────────────────────────────────────────────────
    Hérite de layouts.app : la topbar, le header, le footer, le bouton « retour
    en haut », la barre de progression et le toast sont fournis par le layout
    (partials de base _topbar, _header, _footer).
    Le JavaScript est centralisé dans public/js/oaat.js (bloc §30).

    Variables disponibles (depuis DomaineController@show) :
        $domaine        (Domain)        — domaine affiché (slug de l'URL)
        $nom            (string)        — nom traduit du domaine (repli : slug)
        $summary        (string)        — phrase d'accroche (intro, sinon activities)
        $objectives     (string)        — objectif général (bandeau du héro)
        $interventions  (array<string>) — liste « Nos interventions »
        $compteurs      (array)         — realises, a_financer, partenaires, premier_projet
        $periode        (string)        — « 1998–2013 » (min–max des années)
        $realisations   (Collection)    — lignes « Projets réalisés » (url, annee, titre, meta)
        $projetFinance  (object|null)   — « Projet à financer » (url, titre, description,
                                          budget, duree, beneficiaires, bailleurs)
        $partenaires    (Collection)    — entités partenaires dédupliquées (nom, initiales, url)
        $documents      (Collection)    — 3 documents publiés récents (type, titre, format, taille, url)
        $autresDomaines (Collection)    — autres domaines (nom, url, icone)
        $teinte         (int)           — teinte HSL du domaine (config oaat.domaine_page.tints)
        $pageDomaines   (Page|null)     — page CMS « domaines » (SEO)
        $settings       (Setting|null)  — coordonnées / logo (topbar, header, footer)
        $locale         (string)        — 'fr' | 'en'

    Contrat DOM (oaat.js §30) : compteurs [data-c] (année sans séparateur via [data-y]),
    liens bilingues [data-href-fr]/[data-href-en], partage .sh, apparition des
    sections (main > section:not(#top) > div).

    ⚠ Le corps de la page (sections de la maquette domaine-logistique-v2.html) sera
    implémenté ultérieurement.
--}}
@php
    $locale ??= 'fr';
    $t = fn ($fr, $en) => $locale === 'en' ? $en : $fr;
@endphp
@extends('layouts.app')

@section('meta_title')
    {{ $t($nom.' — Domaines d’intervention — OAAT', $nom.' — Areas of intervention — OAAT') }}
@endsection

@section('meta_description')
    {{ \Illuminate\Support\Str::limit(strip_tags($summary !== '' ? $summary : $objectives), 155)
        ?: $t('Découvrez le domaine '.$nom.' de l’OAAT.', 'Discover the '.$nom.' area of OAAT.') }}
@endsection

@section('content')
    {{-- ─────────────────────────────────────────────────────────────────────
         CORPS DE LA FICHE — à implémenter (maquette domaine-logistique-v2.html) :
             #top (héro) · chiffres [data-c] · « Notre action » ·
             « Projet à financer » · « Réalisations » · « Partenaires » ·
             « Documents du domaine » · « Autres domaines d'intervention » ·
             « Agir avec nous ».
    ───────────────────────────────────────────────────────────────────── --}}
@endsection

@push('scripts')
    <script src="{{ asset('js/oaat.js') }}" defer></script>
@endpush
