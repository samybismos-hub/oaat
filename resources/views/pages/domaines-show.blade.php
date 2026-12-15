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
        $objectives     (string)        — objectif général du domaine (non utilisé par cette vue)
        $bodyHtml       (string)        — corps « Notre action » (HTML RichEditor, repli FR)
        $interventions  (array<string>) — liste « Nos interventions »
        $compteurs      (array)         — realises, a_financer, partenaires, premier_projet
        $periode        (string)        — « 1998–2013 » (min–max des années)
        $realisations   (Collection)    — lignes « Projets réalisés » (url, annee, titre, meta)
        $projetFinance  (object|null)   — « Projet à financer » (url, titre, description,
                                          budget, duree, beneficiaires, bailleurs)
        $partenaires    (Collection)    — entités partenaires dédupliquées (nom, initiales, url)
        $documents      (Collection)    — 3 documents publiés récents (non affichés sur cette vue)
        $autresDomaines (Collection)    — autres domaines (nom, url, icone)
        $teinte         (int)           — teinte HSL du domaine (config oaat.domaine_page.tints)
        $pageDomaines   (Page|null)     — page CMS « domaines » (SEO)
        $settings       (Setting|null)  — coordonnées / logo (topbar, header, footer)
        $locale         (string)        — 'fr' | 'en'

    Contrat DOM (oaat.js §30) : compteurs [data-c] (année sans séparateur via [data-y])
    et apparition progressive des sections (main > section:not(#top) > div). Les liens
    bilingues [data-href-fr]/[data-href-en] et le partage .sh, conservés par le moteur
    partagé, ne sont plus émis par cette page : leur traitement reste inerte.

    Corps de la page (maquette domaine-logistique-v2.html) : fil d'Ariane · héro #top ·
    chiffres [data-c] · « Notre action » + interventions · « Projet à financer » ·
    « Réalisations » · « Partenaires » · « Autres domaines d'intervention » ·
    « Agir avec nous ». La section « Documents du domaine » de la maquette est
    volontairement omise (aucun lien documents ↔ domaine en base).
--}}
@php
    $locale ??= 'fr';
    $t = fn ($fr, $en) => $locale === 'en' ? $en : $fr;

    // 2. Repli de « Notre action » (affiché uniquement si le corps `$bodyHtml` est vide) :
    //    première année d'activité + noms des partenaires (4 au maximum).
    $nbRealises      = (int) $compteurs['realises'];
    $nbAFinancer     = (int) $compteurs['a_financer'];
    $anneeDebut      = $compteurs['premier_projet'] ?? null;
    $partenairesNoms = $partenaires->take(4)->pluck('nom')->implode(', ');
@endphp
@extends('layouts.app')

{{-- SEO : sections tenues sur une seule ligne — toute indentation serait recopiée
     telle quelle dans <title> et dans content="…" (octets parasites). --}}
@section('meta_title'){{ $domaine->seoTitle($locale) ?: $t($nom.' — Domaines d’intervention — OAAT', $nom.' — Areas of intervention — OAAT') }}@endsection

@section('meta_description'){{ $domaine->seoDescription($locale) ?: $t('Découvrez le domaine '.$nom.' de l’OAAT.', 'Discover the '.$nom.' area of OAAT.') }}@endsection

@section('content')
    {{-- ═══════════════════════════════════════════════════════════════════
         FIL D'ARIANE
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="border-b border-line bg-mist print:hidden">
        <nav aria-label="{{ $t('Fil d’Ariane', 'Breadcrumb') }}" class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-5 py-3 text-sm text-ink/60 lg:px-8">
            <a href="{{ route('accueil', ['locale' => $locale]) }}" class="transition hover:text-lake">{{ $t('Accueil', 'Home') }}</a>
            <span aria-hidden="true">›</span>
            <a href="{{ route('domaines.index', ['locale' => $locale]) }}" class="transition hover:text-lake">{{ $t('Domaines d’intervention', 'Areas of intervention') }}</a>
            <span aria-hidden="true">›</span>
            <span class="text-ink">{{ $nom }}</span>
        </nav>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         HÉRO DU DOMAINE (#top)
    ═══════════════════════════════════════════════════════════════════ --}}
    <section id="top" class="bg-white">
        <div class="mx-auto max-w-7xl px-5 pb-10 pt-10 lg:px-8 lg:pt-14">
            <p class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-wider">
                <span class="text-lake">{{ $t('Domaine d’intervention', 'Area of intervention') }}</span>
                <span class="text-ink/25" aria-hidden="true">|</span>
                <span class="text-ink/70">{{ $compteurs['realises'] }} <span>{{ $t('projets réalisés', 'completed projects') }}</span></span>
                @if ($periode !== '')
                    <span class="text-ink/25" aria-hidden="true">|</span>
                    <span class="text-ink/70">{{ $periode }}</span>
                @endif
            </p>
            <h1 class="mt-5 max-w-4xl font-serif text-4xl font-semibold leading-tight text-ink md:text-5xl">{{ $nom }}</h1>
            @if ($summary !== '')
                <p class="mt-6 max-w-3xl border-l-4 border-ochre pl-5 text-lg leading-relaxed text-ink/70">{{ $summary }}</p>
            @endif
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════
         CHIFFRES CLÉS — compteurs animés par oaat.js §30 ([data-c])
    ═══════════════════════════════════════════════════════════════════ --}}
    <section aria-label="{{ $t('Chiffres', 'Figures') }}">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <dl class="grid grid-cols-2 gap-px border border-line bg-line lg:grid-cols-4">
                <div class="flex flex-col-reverse justify-end bg-white px-5 py-7 md:px-8 md:py-10">
                    <dt class="mt-2 text-xs font-semibold uppercase tracking-wider text-ink/60"><span>{{ $t('Projets réalisés', 'Completed projects') }}</span></dt>
                    <dd data-c="{{ $compteurs['realises'] }}" class="font-serif text-4xl font-semibold text-ink md:text-5xl">{{ $compteurs['realises'] }}</dd>
                </div>
                <div class="flex flex-col-reverse justify-end bg-white px-5 py-7 md:px-8 md:py-10">
                    <dt class="mt-2 text-xs font-semibold uppercase tracking-wider text-ink/60"><span>{{ $t('Projet à financer', 'Project to fund') }}</span></dt>
                    <dd data-c="{{ $compteurs['a_financer'] }}" class="font-serif text-4xl font-semibold text-ink md:text-5xl">{{ $compteurs['a_financer'] }}</dd>
                </div>
                <div class="flex flex-col-reverse justify-end bg-white px-5 py-7 md:px-8 md:py-10">
                    <dt class="mt-2 text-xs font-semibold uppercase tracking-wider text-ink/60"><span>{{ $t('Partenaires', 'Partners') }}</span></dt>
                    <dd data-c="{{ $compteurs['partenaires'] }}" class="font-serif text-4xl font-semibold text-ink md:text-5xl">{{ $compteurs['partenaires'] }}</dd>
                </div>
                <div class="flex flex-col-reverse justify-end bg-white px-5 py-7 md:px-8 md:py-10">
                    <dt class="mt-2 text-xs font-semibold uppercase tracking-wider text-ink/60"><span>{{ $t('Premier projet', 'First project') }}</span></dt>
                    <dd data-c="{{ $compteurs['premier_projet'] ?? 0 }}" data-y class="font-serif text-4xl font-semibold text-ink md:text-5xl">{{ $compteurs['premier_projet'] ?? 0 }}</dd>
                </div>
            </dl>
        </div>
    </section>
    {{-- ═══════════════════════════════════════════════════════════════════
         NOTRE ACTION + NOS INTERVENTIONS
    ═══════════════════════════════════════════════════════════════════ --}}
    <section class="mt-14 bg-mist py-14 md:py-20">

        <div class="mx-auto max-w-7xl px-5 ">
            <div>
                @if ($bodyHtml !== '')
                <p class="font-serif text-2xl leading-snug text-ink md:text-[1.75rem]">

                    <div class="max-w-[68ch] text-2xl leading-relaxed text-ink/85
                                [&>h2]:mt-8 [&>h2]:font-serif [&>h2]:text-3xl [&>h2]:font-semibold [&>h2]:text-ink
                                [&>p]:leading-snug [&>p+p]:mt-5
                                [&>ul]:mt-5 [&>ul]:list-disc [&>ul]:pl-6 [&>ul>li]:mt-2">
                        {!! $bodyHtml !!}
                    </div>
                </p>
                
                @elseif ($nbRealises > 0 && $anneeDebut !== null)
                    <p class="font-serif text-2xl leading-snug text-ink md:text-[1.75rem]">
                        @if ($partenairesNoms !== '')
                            {{ $t("Depuis {$anneeDebut}, l’OAAT a réalisé {$nbRealises} ".($nbRealises > 1 ? 'projets' : 'projet')." dans le domaine {$nom}, avec des partenaires tels que {$partenairesNoms}.", "Since {$anneeDebut}, OAAT has carried out {$nbRealises} ".($nbRealises > 1 ? 'projects' : 'project')." in the {$nom} area, with partners such as {$partenairesNoms}.") }}
                        @else
                            {{ $t("Depuis {$anneeDebut}, l’OAAT a réalisé {$nbRealises} ".($nbRealises > 1 ? 'projets' : 'projet')." dans le domaine {$nom}.", "Since {$anneeDebut}, OAAT has carried out {$nbRealises} ".($nbRealises > 1 ? 'projects' : 'project')." in the {$nom} area.") }}
                        @endif
                    </p>
                    @if ($nbAFinancer > 0)
                        <p class="mt-5 max-w-[68ch] text-[17px] leading-relaxed text-ink/75">
                            {{ $t("{$nbAFinancer} ".($nbAFinancer > 1 ? 'projets de ce domaine sont disponibles' : 'projet de ce domaine est disponible')." en attente de financement.", "{$nbAFinancer} ".($nbAFinancer > 1 ? 'projects in this area are available' : 'project in this area is available')." awaiting funding.") }}
                        </p>
                    @endif
                @endif
            </div>
        </div>




        @if (! empty($interventions))
            <div class="mx-auto max-w-7xl px-5 lg:px-8 mt-14">
                <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $t('Ce que nous faisons', 'What we do') }}</p>
                <h2 class="mt-3 font-serif text-3xl font-semibold leading-tight md:text-4xl text-ink">{{ $t('Nos interventions', 'Our interventions') }}</h2>
                <ol class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach ($interventions as $intervention)
                        <li class="border border-line border-t-4 border-t-ochre bg-white p-6 md:p-8">
                            <span class="font-serif text-3xl font-semibold text-ochre">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <p class="mt-3 text-[17px] leading-relaxed text-ink">{{ $intervention }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </section>
    {{-- ═══════════════════════════════════════════════════════════════════
         PROJET À FINANCER
    ═══════════════════════════════════════════════════════════════════ --}}
    @if ($projetFinance)
        <section class="bg-deep text-white py-14 md:py-20">
            <div class="mx-auto max-w-7xl px-5 lg:px-8 grid gap-10 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] lg:gap-16">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ochre">{{ $t('Projet à financer', 'Project to fund') }}</p>
                    <h2 class="mt-3 break-words font-serif text-3xl font-semibold leading-tight text-white md:text-4xl">{{ $projetFinance->titre }}</h2>
                    @if ($projetFinance->description !== '')
                        <p class="mt-5 max-w-[60ch] text-[17px] leading-relaxed text-white/80">{{ $projetFinance->description }}</p>
                    @endif
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ $projetFinance->url }}" class="bg-ochre px-6 py-3.5 text-center font-semibold text-deep transition hover:bg-white">{{ $t('Voir le projet', 'See the project') }}</a>
                        <a class="border border-white/40 px-6 py-3.5 text-center font-semibold text-white transition hover:bg-white hover:text-deep"
                           href="{{ route('contact', ['locale' => $locale, 'objet' => 'f']) }}">
                           {{ $t('Soutenir ce projet', 'Support this project') }}
                        </a>
                    </div>
                </div>
                <dl class="divide-y divide-white/15 self-start border-y border-white/15">
                    <div class="py-3.5">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-white/60"><span>Budget</span></dt>
                        <dd class="mt-1 font-semibold text-white">{{ $projetFinance->budget }}</dd>
                    </div>
                    <div class="py-3.5">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-white/60"><span>{{ $t('Durée', 'Duration') }}</span></dt>
                        <dd class="mt-1 font-semibold text-white">{{ $projetFinance->duree }}</dd>
                    </div>
                    <div class="py-3.5">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-white/60"><span>{{ $t('Bénéficiaires', 'Beneficiaries') }}</span></dt>
                        <dd class="mt-1 font-semibold text-white">{{ $projetFinance->beneficiaires }}</dd>
                    </div>
                    <div class="py-3.5">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-white/60"><span>{{ $t('Bailleurs identifiés', 'Identified donors') }}</span></dt>
                        <dd class="mt-1 font-semibold text-white">{{ $projetFinance->bailleurs }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    @endif
    {{-- ═══════════════════════════════════════════════════════════════════
         RÉALISATIONS
    ═══════════════════════════════════════════════════════════════════ --}}
    <section class="py-14 md:py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $t('Réalisations', 'Achievements') }}</p>
            <h2 class="mt-3 font-serif text-3xl font-semibold leading-tight md:text-4xl text-ink">{{ $t('Projets réalisés', 'Completed projects') }}</h2>
            @if ($realisations->isNotEmpty())
                <ul class="mt-8 divide-y divide-line border-y border-line">
                    @foreach ($realisations as $realisation)
                        <li>
                            <a href="{{ $realisation->url }}" class="group grid grid-cols-[3.75rem_minmax(0,1fr)] gap-x-4 py-5 transition hover:bg-mist sm:grid-cols-[6rem_minmax(0,1fr)_auto] sm:gap-x-8 sm:px-4">
                                <span class="font-serif text-xl font-semibold text-ochre sm:text-2xl">{{ $realisation->annee }}</span>
                                <div class="min-w-0">
                                    <h3 class="break-words font-serif text-lg font-semibold leading-snug text-ink group-hover:text-lake sm:text-xl">{{ $realisation->titre }}</h3>
                                    @if ($realisation->meta !== '')
                                        <p class="mt-1 text-sm text-ink/60">{{ $realisation->meta }}</p>
                                    @endif
                                </div>
                                <span class="hidden self-center text-lake transition group-hover:translate-x-1 sm:block" aria-hidden="true">→</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-8 border border-dashed border-line bg-white p-5 text-sm text-ink/65">{{ $t('Aucun projet réalisé n’est répertorié dans ce domaine à ce jour.', 'No completed project is currently listed in this area.') }}</p>
            @endif
            <p class="mt-6 text-sm">
                <a href="{{ route('projets.index', ['locale' => $locale]) }}" class="font-semibold text-lake underline-offset-4 hover:underline"><span>{{ $t('Voir tous les projets de l’OAAT', 'See all OAAT projects') }}</span> →</a>
            </p>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════
         PARTENAIRES
    ═══════════════════════════════════════════════════════════════════ --}}
    <section class="bg-mist py-14 md:py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $t('Partenaires', 'Partners') }}</p>
            <h2 class="mt-3 font-serif text-3xl font-semibold leading-tight md:text-4xl text-ink">{{ $t('Ils nous ont accompagnés', 'They supported us') }}</h2>
            @if ($partenaires->isNotEmpty())
                <div class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($partenaires as $partenaire)
                        <a href="{{ $partenaire->url }}" class="flex min-w-0 items-center gap-3 border border-line bg-white px-4 py-4 text-sm font-semibold text-ink transition hover:border-lake hover:text-lake">
                            <span class="grid h-9 w-9 shrink-0 place-items-center bg-ink/80 text-[10px] font-bold text-white">{{ $partenaire->initiales }}</span>
                            <span class="min-w-0 break-words">{{ $partenaire->nom }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="mt-8 border border-dashed border-line bg-white p-5 text-sm text-ink/65">{{ $t('Aucun partenaire n’est associé à ce domaine à ce jour.', 'No partner is currently associated with this area.') }}</p>
            @endif
            <p class="mt-6 text-sm">
                <a href="{{ route('partenaires', ['locale' => $locale]) }}" class="font-semibold text-lake underline-offset-4 hover:underline"><span>{{ $t('Voir tous les partenaires', 'See all partners') }}</span> →</a>
            </p>
        </div>
    </section>
    {{-- ═══════════════════════════════════════════════════════════════════
         AUTRES DOMAINES D'INTERVENTION
    ═══════════════════════════════════════════════════════════════════ --}}
    @if ($autresDomaines->isNotEmpty())
        <section class="bg-white py-14 md:py-20">
            <div class="mx-auto max-w-7xl px-5 lg:px-8">
                <h2 class="mt-5 font-serif text-3xl font-semibold leading-tight text-ink md:text-4xl">{{ $t('Autres domaines d’intervention', 'Other areas of intervention') }}</h2>
                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($autresDomaines as $autre)
                        <a href="{{ $autre->url }}" class="group flex min-h-[5.25rem] items-center gap-4 border border-line bg-white px-6 py-5 transition duration-300 hover:border-lake hover:shadow-md">
                            <svg viewBox="0 0 24 24" class="h-6 w-6 shrink-0 text-lake" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $autre->icone }}"/></svg>
                            <span class="grow font-medium leading-snug text-ink transition group-hover:text-lake">{{ $autre->nom }}</span>
                            <span class="shrink-0 text-ink transition duration-300 group-hover:translate-x-1" aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════
         AGIR AVEC NOUS
    ═══════════════════════════════════════════════════════════════════ --}}
    <section class="bg-lake text-white py-14 md:py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-ochre">{{ $t('Agir avec nous', 'Act with us') }}</p>
                <h2 class="mt-3 font-serif text-3xl font-semibold leading-tight md:text-4xl text-white">{{ $t('Un projet dans le domaine '.$nom.' ?', 'A project in the '.$nom.' area?') }}</h2>
                <p class="mt-4 max-w-[60ch] text-[17px] leading-relaxed text-white/80">{{ $t('Parlons de la façon dont l’OAAT peut agir avec vous.', 'Let us discuss how OAAT can act with you.') }}</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <a class="bg-ochre px-7 py-3.5 text-center font-semibold text-deep transition hover:bg-white"
                   href="{{ route('contact', ['locale' => $locale, 'objet' => 'i']) }}"
                   >{{ $t('Nous contacter', 'Contact us') }}</a>
                <a href="{{ route('projets.index', ['locale' => $locale]) }}" class="border border-white/40 px-7 py-3.5 text-center font-semibold text-white transition hover:bg-white hover:text-deep">{{ $t('Voir les projets', 'See the projects') }}</a>
            </div>
        </div>
    </section>

    {{-- Champ invisible pour la copie du lien direct (oaat.js §18) --}}
    <input id="cpi" class="sr-only" tabindex="-1" aria-hidden="true" readonly>
@endsection

@push('scripts')
    <script src="{{ asset('js/oaat.js') }}" defer></script>
@endpush
