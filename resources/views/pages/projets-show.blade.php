{{--
    pages/projets-show.blade.php — Fiche détaillée d'un projet.
    ────────────────────────────────────────────────────────────────────────────
    Hérite de layouts.app : la topbar, le header, le footer, le bouton « retour
    en haut », la barre de progression et le toast sont fournis par le layout.

    Variables disponibles (depuis ProjetController@show) :
        $projet      (Project)           — projet affiché (relations domain,
                                           partners et albums.media chargées)
        $experiences (Collection)       — réalisés + en cours (4 max), même domaine
                                           d'abord, jamais de projet ni réalisé ni en
                                           cours (section « Expérience comparable »)
        $connexes (Collection)          — bloc « Prolonger » (3 max), statuts adaptés
                                           au statut de la fiche, sans doublon avec
                                           $experiences (exclusions cumulées)
        $settings    (Setting|null)
        $founder     (TeamMember|null)   — membre marqué fondateur (bloc interlocuteur)
        $locale      (string)           — 'fr' | 'en'

    Sections de la page (ancres de la sous-navigation #sn) :
        #apercu  #contexte  #composantes  #zone  #financement
        #experience  #galerie  #soutenir

    Interactions : le JavaScript est centralisé dans public/js/oaat.js
    (galerie #lb, copie #cpi, impression #pr, sous-nav #sn, barre mobile #mb).
--}}
@extends('layouts.app')

@php
    $locale ??= 'fr';
    $t = fn ($fr, $en) => $locale === 'en' ? $en : $fr;

    // ─────────────────────────────────────────────────────────────────────
    //  1. Données locales du projet (bilingue, prêtes à afficher)
    // ─────────────────────────────────────────────────────────────────────
    $titre     = trim((string) $projet->getTranslation('title', $locale));
    $domaine   = trim((string) ($projet->domain?->getTranslation('name', $locale) ?? ''));
    $objectifs = trim((string) $projet->getTranslation('objectives', $locale));
    $resultats = trim((string) $projet->getTranslation('results', $locale));
    $zone      = trim(implode(' · ', array_values(array_filter([$projet->city, $projet->country]))));

    // Contenu éditorial des sections « Contexte », « Objectif général » et
    // « Composantes » (saisi depuis l'admin — voir ProjectForm).
    $contexteParagraphes = collect(explode("\n\n", trim((string) $projet->getTranslation('contexte', $locale))))
        ->map(fn (string $p) => trim($p))
        ->filter()
        ->values();
    $objectifGeneral = trim((string) $projet->getTranslation('objectif_general', $locale));
    $composantesData = collect($projet->composantes ?? []);

    // Mention de crédit photo : saisie dans l'admin du projet (ProjectForm § « Crédit photo »),
    // affichée sous la photo de couverture et sous chaque photo de la galerie.
    $creditPhoto = trim((string) $projet->getTranslation('credit_photo', $locale)) ?: 'OAAT';

    // Famille visuelle du statut : « w » = à financer (pastille ochre),
    // « d » = réalisé / en cours (pastille verte).
    $aFinancer = $projet->statut_court === 'w';
    $statut    = $projet->statusLabel($locale);

    $beneficiaires = $projet->beneficiariesLabel($locale);

    // Bailleurs (rôle « funder ») et mise en œuvre (rôle « implementer »)
    // issus de la table pivot project_partner.
    $funders = $projet->relationLoaded('partners')
        ? $projet->partners->filter(fn ($p) => ($p->pivot?->role?->value ?? null) === 'funder')->values()
        : collect();

    $bailleurs    = $funders->isNotEmpty() ? $funders->pluck('name')->join(', ') : '—';
    $miseEnOeuvre = $projet->implementationPartnersLabel($locale);
    if ($miseEnOeuvre === '—') {
        $miseEnOeuvre = 'OAAT';
    }

    // ─────────────────────────────────────────────────────────────────────
    //  2. Visuels : couverture (collection « cover ») + galerie des albums
    // ─────────────────────────────────────────────────────────────────────
    $heroUrl = '';
    if ($couverture = $projet->getFirstMedia('cover')) {
        $heroUrl = $couverture->hasGeneratedConversion('hero')
            ? $couverture->getUrl('hero')
            : $couverture->getUrl();
    }

    $photos = collect();
    foreach ($projet->albums as $album) {
        foreach ($album->getMedia('photos') as $photo) {
            $photos->push([
                'thumb' => $photo->hasGeneratedConversion('card') ? $photo->getUrl('card') : $photo->getUrl(),
                'full'  => $photo->getUrl(),
                'title' => trim((string) $album->getTranslation('title', $locale)) ?: $titre,
            ]);
        }
    }

    // ─────────────────────────────────────────────────────────────────────
    //  3. E-mails automatiques (« Demander un document », « Soutenir »)
    // ─────────────────────────────────────────────────────────────────────
    // Aucun nom ni adresse figés dans la vue : l'interlocuteur est le membre
    // marqué fondateur (TeamMember::is_founder), l'adresse vient des réglages.
    $email = (string) ($settings?->email ?? '');

    // ─────────────────────────────────────────────────────────────────────
    //  4. Sélecteurs de sections (affichées seulement si un contenu existe)
    // ─────────────────────────────────────────────────────────────────────
    // Sections éditoriales « Contexte » / « Composantes » : affichées dès que
    // du contenu a été saisi dans l'admin (plus aucun slug « caché » en dur).
    $editorial    = $projet->hasEditorialContent();
    $aContexte    = $contexteParagraphes->isNotEmpty();
    $aComposantes = $objectifGeneral !== '' || $composantesData->isNotEmpty();

    $aApercu = $objectifs !== '' || $resultats !== '';
    $aZone   = $zone !== '' || $beneficiaires !== '—';
    $aExp    = $experiences->isNotEmpty();
@endphp

{{-- ─── SEO : titre & description dynamiques ───────────────────────────── --}}
@section('meta_title')
    {{ trim($titre . ' — ' . $t('Projet', 'Project') . ' — OAAT') }}
@endsection

@section('meta_description')
    {{ \Illuminate\Support\Str::limit(strip_tags($objectifs ?: ($resultats ?: $titre)), 155) }}
@endsection

@push('head')
    @if ($heroUrl !== '')
        <meta property="og:image" content="{{ $heroUrl }}">
    @endif
@endpush

@section('content')

    {{-- ═══════════════════════════════════════════════════════════════════
         FIL D'ARIANE
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="border-b border-line bg-mist print:hidden">
        <nav aria-label="{{ $t('Fil d’Ariane', 'Breadcrumb') }}"
             class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-5 py-3 text-sm text-ink/60 lg:px-8">
            <a href="{{ route('accueil', ['locale' => $locale]) }}" class="transition hover:text-lake">
                {{ $t('Accueil', 'Home') }}
            </a>
            <span aria-hidden="true">›</span>
            <a href="{{ route('projets.index', ['locale' => $locale]) }}" class="transition hover:text-lake">
                {{ $t('Projets', 'Projects') }}
            </a>
            <span aria-hidden="true">›</span>
            <span class="text-ink">{{ $titre }}</span>
        </nav>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         HERO DU PROJET (#top)
    ═══════════════════════════════════════════════════════════════════ --}}
    <section id="top" class="bg-white">
        <div class="mx-auto max-w-7xl px-5 pb-10 pt-10 lg:px-8 lg:pt-14">

            {{-- ▸ Identification : domaine, statut --}}
            <p class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-wider" data-r>
                @if ($domaine !== '')
                    <span class="text-ink/70">{{ $domaine }}</span>
                    <span class="text-ink/25" aria-hidden="true">|</span>
                @endif
                <span class="inline-flex items-center gap-2 {{ $aFinancer ? 'text-ochre-dark' : 'text-moss' }}">
                    <i class="h-2 w-2 {{ $aFinancer ? 'bg-ochre' : 'bg-moss' }}"></i>
                    <span>{{ $statut }}</span>
                </span>
            </p>

            {{-- ▸ Titre --}}
            <h1 class="mt-5 max-w-4xl font-serif text-4xl font-semibold leading-tight text-ink md:text-5xl" data-r>
                {{ $titre }}
            </h1>

            {{-- ▸ Synthèse — reprise des objectifs --}}
            @if ($objectifs !== '')
                <p class="mt-6 max-w-3xl border-l-4 border-ochre pl-5 text-lg leading-relaxed text-ink/70" data-r>
                    {{ $objectifs }}
                </p>
            @endif
        </div>

        {{-- ▸ Visuel de couverture (21:9), si une image est publiée --}}
        @if ($heroUrl !== '')
            <figure class="mx-auto max-w-7xl px-5 pb-12 lg:px-8">
                <img src="{{ $heroUrl }}" alt="{{ $titre }}" class="aspect-[21/9] w-full object-cover">
                <figcaption class="mt-2 flex flex-wrap justify-between gap-2 text-xs text-ink/60">
                    <span>{{ $titre }}</span>
                    <span>{{ $t('Crédit', 'Credit') }} : {{ $creditPhoto }}</span>
                </figcaption>
            </figure>
        @endif
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════
         SOUS-NAVIGATION (#sn) — ancres vers les sections de la page
         Surlignage piloté par oaat.js §11 (scrollspy : border-lake + text-lake)
    ═══════════════════════════════════════════════════════════════════ --}}
    <div id="sn" class="sticky top-[60px] z-30 border-y border-line bg-white/95 backdrop-blur print:hidden">
        <nav class="mx-auto flex max-w-7xl overflow-x-auto px-5 lg:px-8" aria-label="{{ $t('Sections', 'Sections') }}">
            @php $snClass = 'shrink-0 whitespace-nowrap border-b-2 px-4 py-3.5 text-sm font-medium transition border-transparent text-ink/70 hover:text-lake'; @endphp

            @if ($aApercu)
                <a href="#apercu" class="shrink-0 whitespace-nowrap border-b-2 border-lake px-4 py-3.5 text-sm font-medium transition text-lake">{{ $t('Aperçu', 'Overview') }}</a>
            @endif
            @if ($aContexte)
                <a href="#contexte" class="{{ $snClass }}">{{ $t('Contexte', 'Context') }}</a>
            @endif
            @if ($aComposantes)
                <a href="#composantes" class="{{ $snClass }}">{{ $t('Composantes', 'Components') }}</a>
            @endif
            @if ($aZone)
                <a href="#zone" class="{{ $snClass }}">{{ $t('Zone', 'Area') }}</a>
            @endif
            <a href="#financement" class="{{ $snClass }}">{{ $t('Financement', 'Funding') }}</a>
            @if ($aExp)
                <a href="#experience" class="{{ $snClass }}">{{ $t('Expérience', 'Experience') }}</a>
            @endif
            @if ($photos->isNotEmpty())
                <a href="#galerie" class="{{ $snClass }}">{{ $t('Galerie', 'Gallery') }}</a>
            @endif
            <a href="#soutenir" class="{{ $snClass }}">{{ $t('Soutenir', 'Support') }}</a>
        </nav>
    </div>


    {{-- ═══════════════════════════════════════════════════════════════════
         GRILLE PRINCIPALE — FICHE (aside) + CONTENU (colonne éditoriale)
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="mx-auto grid max-w-7xl gap-12 px-5 py-14 lg:grid-cols-[minmax(0,1fr)_21rem] lg:gap-16 lg:px-8">

        {{-- ▸▸ FICHE DU PROJET (colonne de droite, collante) ▸▸ --}}
        <aside class="lg:col-start-2 lg:row-start-1">
            <div class="lg:sticky lg:top-[130px]">
                <div class="border border-line bg-white">

                    <div class="border-b border-line bg-mist px-6 py-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-lake">{{ $t('Fiche du projet', 'Project fact sheet') }}</h2>
                    </div>

                    {{-- ═══ Métadonnées ═══ --}}
                    <dl class="divide-y divide-line px-6">
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Statut', 'Status') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $statut }}</dd>
                        </div>
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Domaine', 'Area') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $domaine !== '' ? $domaine : '—' }}</dd>
                        </div>
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Budget global', 'Total budget') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $projet->budgetLabel($locale) }}</dd>
                        </div>
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Durée', 'Duration') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $projet->durationLabel($locale) }}</dd>
                        </div>
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Bénéficiaires', 'Beneficiaries') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $beneficiaires }}</dd>
                        </div>
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t("Zone d'intervention", 'Area of intervention') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $zone !== '' ? $zone : '—' }}</dd>
                        </div>
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Bailleurs identifiés', 'Identified donors') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $bailleurs }}</dd>
                        </div>
                        <div class="py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Mise en œuvre', 'Implementation') }}</dt>
                            <dd class="mt-1 font-semibold text-ink">{{ $miseEnOeuvre }}</dd>
                        </div>
                    </dl>


                    {{-- ═══ Actions ═══ --}}
                    <div class="space-y-3 border-t border-line p-6">
                        <a href="#soutenir"
                           class="block bg-lake px-6 py-3.5 text-center font-semibold text-white transition hover:bg-deep">{{ $t('Soutenir ce projet', 'Support this project') }}</a>

                        </div>

                    {{-- ═══ Outils : copier, imprimer, partager ═══ --}}
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line px-6 py-4 text-sm text-ink/60 print:hidden">
                        <button type="button" class="cp inline-flex items-center gap-2 transition hover:text-lake">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10 13a5 5 0 007.07 0l3-3a5 5 0 00-7.07-7.07l-1.5 1.5M14 11a5 5 0 00-7.07 0l-3 3a5 5 0 007.07 7.07l1.5-1.5"/>
                            </svg>
                            <span>{{ $t('Copier le lien', 'Copy link') }}</span>
                        </button>
                        <button type="button" id="pr" class="inline-flex items-center gap-2 transition hover:text-lake">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2M7 14h10v7H7z"/>
                            </svg>
                            <span>{{ $t('Imprimer', 'Print') }}</span>
                        </button>
                        <a class="sh inline-flex items-center gap-2 transition hover:text-lake" href="mailto:">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 6h18v12H3zM3 7l9 6 9-6"/>
                            </svg>
                            <span>{{ $t('Partager', 'Share') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </aside>

        {{-- ▸▸ CONTENU ÉDITORIAL (colonne principale) ▸▸ --}}
        <div class="min-w-0 lg:col-start-1 lg:row-start-1">


            {{-- ═══ APERÇU DU PROJET (#apercu) ═══ --}}
            @if ($aApercu)
                <section id="apercu" class="scroll-mt-40">
                    <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Aperçu du projet', 'Project overview') }}</h2>

                    @if ($objectifs !== '')
                        <p class="mt-5 max-w-[68ch] text-[17px] leading-relaxed text-ink/80">{{ $objectifs }}</p>
                    @endif

                    @if ($resultats !== '')
                        <h3 class="mt-8 font-serif text-xl font-semibold text-lake">{{ $t('Résultats', 'Results') }}</h3>
                        <p class="mt-2 max-w-[68ch] text-[17px] leading-relaxed text-ink/80">{{ $resultats }}</p>
                    @endif
                </section>
            @endif

            {{-- ═══ CONTEXTE ET ENJEUX (#contexte) ═══ --}}
            @if ($aContexte)
                <section id="contexte" class="scroll-mt-40 mt-14 border-t border-line pt-10">
                    <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Contexte et enjeux', 'Context and challenges') }}</h2>

                    @foreach ($contexteParagraphes as $paragraphe)
                        <p class="mt-5 max-w-[68ch] text-[17px] leading-relaxed text-ink/80">{{ $paragraphe }}</p>
                    @endforeach
                </section>
            @endif


            {{-- ═══ OBJECTIFS ET COMPOSANTES (#composantes) ═══ --}}
            @if ($aComposantes)
                <section id="composantes" class="scroll-mt-40 mt-14 border-t border-line pt-10">
                    <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Objectifs et composantes', 'Objectives and components') }}</h2>

                    @if ($objectifGeneral !== '')
                        <p class="mt-5 max-w-[68ch] text-[17px] leading-relaxed text-ink/80">{{ $objectifGeneral }}</p>
                    @endif

                    @if ($composantesData->isNotEmpty())
                        <div class="mt-6 overflow-x-auto border border-line">
                            <table class="w-full min-w-[620px] border-collapse text-left text-sm">
                                <thead class="bg-mist text-xs uppercase tracking-wider text-ink/60">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold" scope="col">{{ $t('Composante', 'Component') }}</th>
                                        <th class="px-4 py-3 font-semibold" scope="col">{{ $t('Ce que prévoit le projet', 'Planned works') }}</th>
                                        <th class="px-4 py-3 font-semibold" scope="col">{{ $t('Résultat attendu', 'Expected result') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line bg-white">
                                    @foreach ($composantesData as $c)
                                        <tr>
                                            <th class="w-1/4 px-4 py-4 align-top font-semibold text-ink" scope="row">
                                                {{ $t($c['nom_fr'] ?? '', $c['nom_en'] ?? '') }}
                                            </th>
                                            <td class="px-4 py-4 align-top text-ink/75">{{ $t($c['prevoit_fr'] ?? '', $c['prevoit_en'] ?? '') }}</td>
                                            <td class="px-4 py-4 align-top text-ink/75">{{ $t($c['resultat_fr'] ?? '', $c['resultat_en'] ?? '') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif


            {{-- ═══ ZONE D'INTERVENTION (#zone) ═══ --}}
            @if ($aZone)
                <section id="zone" class="scroll-mt-40 mt-14 border-t border-line pt-10">
                    <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Bénéficiaires et zone d’intervention', 'Beneficiaries and area of intervention') }}</h2>

                    <p class="mt-5 max-w-[68ch] text-[17px] leading-relaxed text-ink/80">
                        @if ($zone !== '' && $beneficiaires !== '—')
                            {{ $t("Le projet est mené à {$zone} et s'adresse à {$beneficiaires}.",
                                  "The project is carried out in {$zone} and targets {$beneficiaires}.") }}
                        @elseif ($zone !== '')
                            {{ $t("Le projet est mené à {$zone}.", "The project is carried out in {$zone}.") }}
                        @else
                            {{ $t("Le projet s'adresse à {$beneficiaires}.", "The project targets {$beneficiaires}.") }}
                        @endif
                    </p>
                </section>
            @endif

            {{-- ═══ FINANCEMENT ET PARTENAIRES (#financement) ═══ --}}
            <section id="financement" class="scroll-mt-40 mt-14 border-t border-line pt-10">
                <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Financement et partenaires', 'Funding and partners') }}</h2>

                {{-- Données financières --}}
                <dl class="mt-6 divide-y divide-line border-y border-line">
                    <div class="grid gap-1 py-3 sm:grid-cols-[13rem_1fr] sm:gap-6">
                        <dt class="text-sm text-ink/60">{{ $t('Statut du financement', 'Funding status') }}</dt>
                        <dd class="font-semibold text-ink">{{ $statut }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[13rem_1fr] sm:gap-6">
                        <dt class="text-sm text-ink/60">{{ $t('Montant à financer', 'Amount to fund') }}</dt>
                        <dd class="font-semibold text-ink">
                            @if ($projet->budget_amount !== null)
                                {{ $projet->budgetLabel($locale) }}
                                <span class="font-normal text-ink/60">({{ $t('budget global', 'total budget') }})</span>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[13rem_1fr] sm:gap-6">
                        <dt class="text-sm text-ink/60">{{ $t('Détail budgétaire', 'Budget breakdown') }}</dt>
                        <dd class="font-semibold text-ink">{{ $t('Communiqué aux partenaires sur demande', 'Provided to partners on request') }}</dd>
                    </div>
                </dl>

                {{-- Partenaires identifiés (bailleurs) --}}
                <div class="mt-8 grid gap-4 sm:grid-cols-3">
                    @forelse ($funders as $partenaire)
                        <div class="flex items-center gap-4 border border-line bg-white p-5">
                            @if ($logoPartenaire = $partenaire->getFirstMediaUrl('logo', 'thumb'))
                                <img src="{{ $logoPartenaire }}" alt="" class="h-12 w-12 shrink-0 object-contain">
                            @else
                                <span class="grid h-12 w-12 shrink-0 place-items-center rounded bg-lake/10 font-serif text-lg font-semibold text-lake">
                                    {{ mb_substr((string) $partenaire->name, 0, 1) }}
                                </span>
                            @endif
                            <div>
                                <p class="font-serif text-lg font-semibold text-ink">{{ $partenaire->name }}</p>
                                <p class="text-sm text-ink/65">{{ $t('Bailleur identifié', 'Identified donor') }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="border border-dashed border-line bg-white p-5">
                            <p class="text-sm text-ink/65">{{ $t('Aucun bailleur identifié pour le moment.', 'No donor identified yet.') }}</p>
                        </div>
                    @endforelse


                    {{-- OAAT : mise en œuvre --}}
                    <div class="flex items-center gap-4 border border-line bg-white p-5">
                        @include('partials._logo_oaat', ['svgClass' => 'h-12 w-12 shrink-0'])
                        <div>
                            <p class="font-serif text-lg font-semibold text-ink">OAAT</p>
                            <p class="text-sm text-ink/65">{{ $t('Organisation de mise en œuvre', 'Implementing organisation') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Rejoindre le partenariat -> formulaire de contact pré-sélectionné --}}
                <p class="mt-6 text-sm text-ink/70">
                    {{ $t('Vous souhaitez rejoindre ce partenariat ?', 'Would you like to join this partnership?') }}
                    <a href="{{ route('contact', ['locale' => $locale, 'objet' => 'p']) }}"
                       class="font-semibold text-lake underline-offset-4 hover:underline">
                        {{ $t('Écrire à l\'OAAT', 'Write to OAAT') }}
                    </a>
                </p>
            </section>


            {{-- ═══ EXPÉRIENCE COMPARABLE (#experience) ═══ --}}
            @if ($aExp)
                <section id="experience" class="scroll-mt-40 mt-14 border-t border-line pt-10">
                    <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Expérience comparable', 'Comparable experience') }}</h2>

                    <p class="mt-5 max-w-[68ch] text-[17px] leading-relaxed text-ink/80">
                        {{ $t('Depuis 1995, l\'OAAT réalise des routes, des ponts et des ouvrages publics avec des agences des Nations Unies et d\'autres bailleurs. Quelques réalisations comparables :',
                              'Since 1995, OAAT has built roads, bridges and public works with UN agencies and other donors. A few comparable achievements:') }}
                    </p>

                    <div class="mt-6 overflow-x-auto border border-line">
                        <table class="w-full min-w-[620px] border-collapse text-left text-sm">
                            <thead class="bg-mist text-xs uppercase tracking-wider text-ink/60">
                                <tr>
                                    <th class="px-4 py-3 font-semibold" scope="col">{{ $t('Année', 'Year') }}</th>
                                    <th class="px-4 py-3 font-semibold" scope="col">{{ $t('Projet', 'Project') }}</th>
                                    <th class="px-4 py-3 font-semibold" scope="col">{{ $t('Bailleur', 'Donor') }}</th>
                                    <th class="px-4 py-3 font-semibold" scope="col">{{ $t('Bénéficiaires', 'Beneficiaries') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-white">
                                @foreach ($experiences as $experience)
                                    @php
                                        $expFunder = $experience->funderLabel($locale);
                                        if ($expFunder === '—') {
                                            $expFunder = $experience->partnersLabel($locale);
                                        }
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-4 font-semibold text-ink">{{ $experience->year() ?? '—' }}</td>
                                        <td class="px-4 py-4">
                                            <a href="{{ route('projets.show', ['locale' => $locale, 'slug' => $experience->slug]) }}"
                                               class="font-semibold text-lake underline-offset-4 hover:underline">
                                                {{ $experience->getTranslation('title', $locale) }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-4 text-ink/75">{{ $expFunder }}</td>
                                        <td class="px-4 py-4 text-ink/75">{{ $experience->beneficiariesLabel($locale) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="mt-5 text-sm">
                        <a href="{{ route('organisation', ['locale' => $locale]) }}#reconnaissance"
                           class="font-semibold text-lake underline-offset-4 hover:underline">
                            {{ $t('Reconnaissance officielle et enregistrement de l\'organisation →', 'Official recognition and registration of the organisation →') }}
                        </a>
                    </p>
                </section>
            @endif


            </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         GALERIE PHOTO (#galerie) — figures .gl pilotées par oaat.js §20
    ═══════════════════════════════════════════════════════════════════ --}}
    @if ($photos->isNotEmpty())
        <section id="galerie" class="scroll-mt-32 border-t border-line bg-mist py-16">
            <div class="mx-auto max-w-7xl px-5 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Galerie photo', 'Photo gallery') }}</h2>
                    <p class="text-sm text-ink/60">{{ $photos->count() }} {{ $t('photos', 'photos') }}</p>
                </div>

                <div class="mt-8 grid gap-x-6 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($photos as $i => $photo)
                        <figure>
                            <button type="button"
                                    class="gl block w-full overflow-hidden bg-mist"
                                    data-full="{{ $photo['full'] }}"
                                    aria-label="{{ $t('Agrandir la photo', 'Enlarge photo') }} {{ $i + 1 }}">
                                <img src="{{ $photo['thumb'] }}" alt="{{ $photo['title'] }}" loading="lazy"
                                     class="aspect-[4/3] w-full object-cover transition duration-500 hover:scale-105">
                            </button>
                            <figcaption class="mt-3 text-sm leading-snug text-ink/80">
                                <span>{{ $photo['title'] }}</span>
                                <span class="mt-1 block text-xs text-ink/50">{{ $t('Crédit', 'Credit') }} : {{ $creditPhoto }}</span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif



    <!-- Appel à soutien -->
    <section id="soutenir" class="scroll-mt-32 bg-deep py-20 text-white">
      <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <div data-r class="max-w-2xl">
          <h2 class="font-serif text-4xl font-semibold">{{ $t('Soutenir ce projet', 'Support this project') }}</h2>
          <p class="mt-4 text-lg text-white/75">
            {{ $t('Trois façons de contribuer au soutien de ce projet.', 'Three ways to contribute to the support of this project.') }}
          </p>
        </div>
        <div class="mt-10 grid gap-5 md:grid-cols-3">
          <div data-r class="sp group relative flex flex-col overflow-hidden border border-white/15 bg-white/5 p-7 transition duration-300 before:pointer-events-none before:absolute before:inset-0 before:opacity-0 before:transition before:duration-300 before:bg-[radial-gradient(260px_circle_at_var(--x,50%)_var(--y,50%),rgba(255,255,255,.12),transparent_70%)] hover:-translate-y-1 hover:border-ochre hover:before:opacity-100">
            <h3 class="relative font-serif text-2xl font-semibold">{{ $t('Financer', 'Fund') }}</h3>
            <p class="relative mt-3 grow text-sm leading-relaxed text-white/75">
              {{ $t('Contribution financière ou cofinancement d’une ou plusieurs composantes du projet.', 'Financial contribution or co-funding of one or more components of the project.') }}
            </p>
            <a class="relative mt-6 inline-flex items-center gap-2 font-semibold text-ochre"
               href="{{ route('contact', ['locale' => $locale, 'objet' => 'f']) }}">
              {{ $t('Écrire à l’OAAT', 'Write to OAAT') }}<span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
            </a>
          </div>
          <div data-r class="sp group relative flex flex-col overflow-hidden border border-white/15 bg-white/5 p-7 transition duration-300 before:pointer-events-none before:absolute before:inset-0 before:opacity-0 before:transition before:duration-300 before:bg-[radial-gradient(260px_circle_at_var(--x,50%)_var(--y,50%),rgba(255,255,255,.12),transparent_70%)] hover:-translate-y-1 hover:border-ochre hover:before:opacity-100">
            <h3 class="relative font-serif text-2xl font-semibold">{{ $t('Partenariat technique', 'Technical partnership') }}</h3>
            <p class="relative mt-3 grow text-sm leading-relaxed text-white/75">
              {{ $t('Expertise, équipements ou appui à la mise en œuvre des ouvrages et des formations.', 'Expertise, equipment or support for the delivery of the works and training.') }}
            </p>
            <a class="relative mt-6 inline-flex items-center gap-2 font-semibold text-ochre"
               href="{{ route('contact', ['locale' => $locale, 'objet' => 'p']) }}">
              {{ $t('Écrire à l’OAAT', 'Write to OAAT') }}<span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
            </a>
          </div>
          <div data-r class="sp group relative flex flex-col overflow-hidden border border-white/15 bg-white/5 p-7 transition duration-300 before:pointer-events-none before:absolute before:inset-0 before:opacity-0 before:transition before:duration-300 before:bg-[radial-gradient(260px_circle_at_var(--x,50%)_var(--y,50%),rgba(255,255,255,.12),transparent_70%)] hover:-translate-y-1 hover:border-ochre hover:before:opacity-100">
            <h3 class="relative font-serif text-2xl font-semibold">{{ $t('Relayer', 'Spread the word') }}</h3>
            <p class="relative mt-3 grow text-sm leading-relaxed text-white/75">
              {{ $t('Mise en relation avec d’autres bailleurs, institutions et réseaux susceptibles de soutenir le projet.', 'Introductions to other donors, institutions and networks that may support the project.') }}
            </p>
            <a class="relative mt-6 inline-flex items-center gap-2 font-semibold text-ochre"
               href="{{ route('contact', ['locale' => $locale, 'objet' => 'i']) }}">
              {{ $t('Écrire à l’OAAT', 'Write to OAAT') }}<span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
            </a>
          </div>
        </div>
        @php
            $founderName = (string) ($founder?->name ?? '');
            $founderRole = (string) ($founder?->getTranslation('role', $locale) ?? '');
        @endphp
        @if ($founderName !== '')
        <p data-r class="mt-10 border-t border-white/15 pt-6 text-sm text-white/70">
          {{ $t('Interlocuteur', 'Contact') }} : {{ $founderName }}@if ($founderRole !== '')<span> — {{ $founderRole }}</span>@endif
          @if ($email !== '')
            — <a class="font-semibold text-ochre underline-offset-4 hover:underline"
               href="{{ route('contact', ['locale' => $locale, 'objet' => 'i']) }}">{{ $email }}</a>
          @endif
        </p>
        @endif
      </div>
    </section>


    <!-- Bloc « Prolonger » : les projets liés (adapté au statut de la fiche) -->
    @if ($connexes->isNotEmpty())
        @php
            $titreConnexes = match ($projet->status->value) {
                'ongoing'   => $t('Autres projets en cours', 'Other ongoing projects'),
                'completed' => $t('Autres réalisations d’OAAT', 'More OAAT achievements'),
                default     => $t('D’autres projets à soutenir', 'More projects to fund'),
            };
        @endphp
        <section class="mx-auto max-w-7xl px-5 py-20 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4" data-r>
                <h2 class="font-serif text-3xl font-semibold text-lake md:text-4xl">
                    {{ $titreConnexes }}
                </h2>
                <a href="{{ route('projets.index', ['locale' => $locale]) }}"
                   class="font-semibold text-lake underline-offset-4 hover:underline">
                    {{ $t('Tous les projets', 'All projects') }} →
                </a>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-3">
                @foreach ($connexes as $connexe)
                    <a data-r href="{{ route('projets.show', ['locale' => $locale, 'slug' => $connexe->slug]) }}"
                       class="group flex flex-col border border-line border-t-4 border-t-ochre bg-white p-6 transition duration-300 hover:-translate-y-1 hover:shadow-lg">
                        <p class="text-xs font-semibold uppercase tracking-wider text-ochre-dark">
                            {{ $connexe->statutCourt === 'w' ? $t('À financer', 'To fund') : $connexe->statusLabel($locale) }}
                        </p>
                        <h3 class="mt-3 grow font-serif text-lg font-semibold leading-snug text-lake">
                            {{ $connexe->getTranslation('title', $locale) }}
                        </h3>
                        <p class="mt-4 border-t border-line pt-4 text-sm text-ink/70">
                            <span>{{ $connexe->budgetLabel($locale) }}</span> · <span>{{ $connexe->durationLabel($locale) }}</span> ·
                            <span>{{ $connexe->beneficiariesLabel($locale) }}</span>
                        </p>
                        <span class="mt-4 inline-flex gap-2 text-sm font-semibold text-lake">
                            {{ $t('Voir la fiche', 'View the sheet') }} <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    {{-- ═══════════════════════════════════════════════════════════════════
         BARRE CTA MOBILE (#mb) — affichée par oaat.js §17 sous 1024 px
    ═══════════════════════════════════════════════════════════════════ --}}
    <div id="mb"
         class="fixed inset-x-0 bottom-0 z-40 translate-y-full border-t border-line bg-white/95 p-3 pr-20 backdrop-blur transition duration-300 lg:hidden print:hidden">
        <a href="#soutenir"
           class="block bg-lake px-6 py-3.5 text-center font-semibold text-white transition hover:bg-deep">{{ $t('Soutenir ce projet', 'Support this project') }}</a>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         COULEUR DE COPIER LE LIEN — cible de oaat.js §18
    ═══════════════════════════════════════════════════════════════════ --}}
    <input id="cpi" class="sr-only" tabindex="-1" aria-hidden="true" readonly>

    {{-- ═══════════════════════════════════════════════════════════════════
         VISIONNEUSE PHOTOS (#lb) — pilotée par oaat.js §20
    ═══════════════════════════════════════════════════════════════════ --}}
    <div id="lb"
         class="fixed inset-0 z-[80] hidden items-center justify-center bg-ink/95 p-4 print:hidden"
         role="dialog" aria-modal="true" aria-label="{{ $t('Galerie photo', 'Photo gallery') }}">
        <button type="button" id="lx" aria-label="{{ $t('Fermer', 'Close') }}"
                class="absolute right-4 top-4 h-11 w-11 border border-white/30 text-white transition hover:bg-white hover:text-ink">✕</button>
        <button type="button" id="lp" aria-label="{{ $t('Photo précédente', 'Previous photo') }}"
                class="absolute left-3 h-11 w-11 border border-white/30 text-white transition hover:bg-white hover:text-ink">‹</button>

        <figure class="w-full max-w-5xl">
            <img id="li" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=="
                 alt="" class="max-h-[78vh] w-full object-contain">
            <figcaption class="mt-3 flex justify-between gap-4 text-sm text-white/80">
                <span id="lc"></span>
                <span id="ln2" class="shrink-0"></span>
            </figcaption>
        </figure>

        <button type="button" id="ln" aria-label="{{ $t('Photo suivante', 'Next photo') }}"
                class="absolute right-3 h-11 w-11 border border-white/30 text-white transition hover:bg-white hover:text-ink">›</button>
    </div>

@endsection

{{-- ─── Scripts : oaat.js gère l'ensemble des interactions de la page ─── --}}
@push('scripts')
    <script src="{{ asset('js/oaat.js') }}"></script>
@endpush

