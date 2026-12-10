{{--
    pages/actualites-show.blade.php — Fiche publique d'une actualité.
    ────────────────────────────────────────────────────────────────────────────
    Hérite de layouts.app : la topbar, le header, le footer, le bouton « retour
    en haut », la barre de progression et le toast sont fournis par le layout.
    Le JavaScript est centralisé dans public/js/oaat.js (aucun script inline).

    Variables disponibles (depuis ActualiteController@show) :
        $actualite (Actuality)    — article affiché (slug de l'URL)
        $related   (Collection)   — 3 actualités publiées récentes (hors article
                                    courant) pour le bloc « À lire aussi »
        $settings  (Setting|null) — coordonnées / logo (topbar, header, footer)
        $locale    (string)       — 'fr' | 'en'

    Design : reproduction fidèle de la maquette « DetailActu ». Aucune classe,
    aucun id ni data-* de la maquette n'est modifié. Les styles des titres et
    paragraphes du corps de l'article sont appliqués au HTML éditable injecté
    via des variantes Tailwind sur le <article> ([&>p]:…, [&>h2]:…), pour un
    rendu identique à la maquette avec un contenu géré depuis l'administration.
--}}
@php
    $locale ??= 'fr';
    $t = fn ($fr, $en) => $locale === 'en' ? $en : $fr;
@endphp
@extends('layouts.app')

@section('meta_title')
    {{ $titre }} — {{ $t('Actualités — OAAT', 'News — OAAT') }}
@endsection

@section('meta_description')
    {{ \Illuminate\Support\Str::limit(strip_tags((string) $resume), 160) }}
@endsection

@push('head')
    @if ($couverture)
        <meta property="og:image" content="{{ $couverture }}">
    @endif
    {{-- Données structurées Schema.org (NewsArticle) — préparées par le
         contrôleur (la clé « @context » ne doit pas être une directive Blade). --}}
    <script type="application/ld+json">
        {!! json_encode($donneesStructurees, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('content')

    {{-- ---------------------------------------------------------------------- --}}
    {{-- FIL D'ARIANE (Breadcrumb)                                              --}}
    {{-- ---------------------------------------------------------------------- --}}
    <div class="border-b border-line bg-mist">
      <nav aria-label="Fil d’Ariane" class="mx-auto max-w-7xl px-5 lg:px-8 flex flex-wrap items-center gap-2 py-3 text-sm text-ink/60">
        <a href="{{ route('accueil', ['locale' => $locale]) }}" class="transition hover:text-lake" data-en="Home">Accueil</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('actualites.index', ['locale' => $locale]) }}" class="transition hover:text-lake" data-en="News">Actualités</a>
        <span aria-hidden="true">›</span>
        <span class="max-w-[14rem] truncate text-ink sm:max-w-md">{{ $titre }}</span>
      </nav>
    </div>

    {{-- ---------------------------------------------------------------------- --}}
    {{-- EN-TÊTE DE L'ARTICLE                                                   --}}
    {{-- ---------------------------------------------------------------------- --}}
    <header class="mx-auto max-w-3xl px-5 lg:px-8 pb-8 pt-10 lg:pt-14">
      <a href="{{ route('actualites.index', ['locale' => $locale]) }}" class="mb-8 inline-block text-sm font-semibold text-lake bg-[linear-gradient(currentColor,currentColor)] bg-[length:0%_2px] bg-[position:0_100%] bg-no-repeat pb-0.5 transition-[background-size] duration-300 hover:bg-[length:100%_2px]">← <span data-en="All news">Toutes les actualités</span></a>

      {{-- Métadonnées : Catégorie, Date, Temps de lecture --}}
      <p class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-wider">
        <span class="text-lake"><span>{{ $catLabel }}</span></span>
        <span class="text-ink/25" aria-hidden="true">|</span>
        <time datetime="{{ $publie?->toDateString() }}" class="text-ink/70"><span>{{ $dateLabel }}</span></time>
        <span class="text-ink/25" aria-hidden="true">|</span>
        <span class="text-ink/70"><span>{{ $t('Lecture : '.$lectureMin.' min', $lectureMin.' min read') }}</span></span>
      </p>


      {{-- Titre principal --}}
      <h1 class="mt-5 font-serif text-4xl font-semibold leading-[1.12] text-ink md:text-[2.9rem]">{{ $titre }}</h1>

      {{-- Chapô --}}
      <p class="mt-6 text-xl leading-relaxed text-ink/75 md:text-[1.4rem] md:leading-relaxed">{{ $resume }}</p>

      {{-- Auteur & Lieu --}}
      <p class="mt-8 border-t border-line pt-4 text-sm text-ink/60"><span>{{ $t('Par','By') }}</span> <span class="font-semibold text-ink">{{$t('Rédaction OAAT','OAAT editorial team')}} </span> · Bukavu, <span>{{ $t('Sud-Kivu', 'South Kivu') }} </span></p>
    </header>

    {{-- ---------------------------------------------------------------------- --}}
    {{-- IMAGE PRINCIPALE DE L'ARTICLE                                          --}}
    {{-- ---------------------------------------------------------------------- --}}
    <figure class="mx-auto max-w-5xl px-5 pb-12 lg:px-8">
      <div class="overflow-hidden bg-deep">
        @if ($couverture)
          <img src="{{ $couverture }}" alt="" fetchpriority="high" class="aspect-[16/9] w-full object-cover">
        @else
          <img data-ph="{{ $titre }}|215" alt="" fetchpriority="high" class="aspect-[16/9] w-full object-cover">
        @endif
      </div>
      <figcaption class="mt-3 text-sm text-ink/60"><span>{{ $t('Illustration', 'Illustration') }} : {{ $legende ?: $t('journée de rencontre avec les partenaires, Bukavu.', 'meeting day with partners, Bukavu.') }} {{ $t('Crédit', 'Credit') }} : {{ $credit ?: $t('OAAT', 'OAAT') }}</span></figcaption>

    </figure>

    {{-- ---------------------------------------------------------------------- --}}
    {{-- CORPS DE L'ARTICLE                                                     --}}
    {{-- Les variantes Tailwind du <article> reproduisent les styles de titre et --}}
    {{-- de paragraphe de la maquette sur le HTML éditable injecté ($corps),     --}}
    {{-- sans modifier la classe existante du <article> de la maquette.          --}}
    {{-- ---------------------------------------------------------------------- --}}
    <article class="mx-auto max-w-3xl px-5 lg:px-8 pb-16
                    [&>h2]:mt-12 [&>h2]:font-serif [&>h2]:text-2xl [&>h2]:font-semibold [&>h2]:leading-snug [&>h2]:text-ink [&>h2]:md:text-[1.7rem]
                    [&>p]:text-[18px] [&>p]:leading-[1.85] [&>p]:text-ink/85 [&>p+p]:mt-6
                    [&>ul]:mt-5 [&>ul]:list-disc [&>ul]:pl-6 [&>ul>li]:mt-2 [&>ul>li]:text-[18px] [&>ul>li]:leading-[1.85] [&>ul>li]:text-ink/85">
      {!! $corps !!}

      {{-- Encadré : À propos de l'OAAT --}}
      <!--section class="mt-14 border-t border-line pt-6" aria-labelledby="t-about">
        <h2 id="t-about" class="text-xs font-semibold uppercase tracking-wider text-ink">{{$t('À propos de l’OAAT','About OAAT')}}</h2>
        <p class="mt-3 text-[15px] leading-relaxed text-ink/70" data-en="">{{ $t('','Created on 10 May 1995 as EAU, renamed EAUR in 2004 and then OAAT in January 2013, the African Organisation for Territorial Development is a Congolese non-governmental organisation headquartered in Nyangezi (Walungu), with an office in Bukavu. It has completed 29 projects since 1994, with United Nations agencies, cooperation agencies, funds and NGOs.') }}</p>
      </section-->

      <section class="mt-14 border-t border-line pt-6" aria-labelledby="t-about">
        <h2 id="t-about" class="text-xs font-semibold uppercase tracking-wider text-ink" data-en="About OAAT">{{ $t('À propos de l’OAAT', 'About OAAT') }}</h2>
        <p class="mt-3 text-[15px] leading-relaxed text-ink/70">{{ $apropos ?: $t('L’OAAT est une organisation non gouvernementale congolaise qui intervient à l’Est de la RD Congo depuis 1995.', 'OAAT is a Congolese non-governmental organisation working in eastern DR Congo since 1995.') }}</p>
      </section>



    </article>

    {{-- ---------------------------------------------------------------------- --}}
    {{-- SECTION : À LIRE AUSSI (Articles similaires)                           --}}
    {{-- ---------------------------------------------------------------------- --}}
    @if ($related->isNotEmpty())
    <section aria-labelledby="t-more" class="border-t border-line py-16 md:py-20">
      <div class="mx-auto max-w-7xl px-5 lg:px-8">

        {{-- En-tête de section --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
          <h2 class="font-serif text-3xl font-semibold text-ink md:text-4xl" data-en="Read more" id="t-more">À lire aussi</h2>
          <a href="{{ route('actualites.index', ['locale' => $locale]) }}" class="text-sm font-semibold text-lake bg-[linear-gradient(currentColor,currentColor)] bg-[length:0%_2px] bg-[position:0_100%] bg-no-repeat pb-0.5 transition-[background-size] duration-300 hover:bg-[length:100%_2px]"><span data-en="All news">Toutes les actualités</span> →</a>
        </div>

        {{-- Grille de cartes d'actualités (jusqu'à 3) --}}
        <div class="mt-10 grid gap-8 sm:grid-cols-3">
          @foreach ($related as $item)
            @php $img = $item->getFirstMediaUrl('cover', 'card'); @endphp
            <a href="{{ route('actualites.show', ['locale' => $locale, 'slug' => $item->slug]) }}" class="group flex flex-col">
              <div class="overflow-hidden bg-mist">
                @if ($img)
                  <img src="{{ $img }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105">
                @else
                  <img data-ph="{{ $item->getTranslation('title', $locale) }}|215" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105">
                @endif
              </div>
              <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-ink/55"><span>{{ $item->category?->getLabelFor($locale) }}</span> · {{ $item->published_at?->format('Y') }}</p>

              <h3 class="mt-2 font-serif text-lg font-semibold leading-snug text-ink transition group-hover:text-lake">{{ $item->getTranslation('title', $locale) }}</h3>
            </a>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    {{-- ---------------------------------------------------------------------- --}}
    {{-- SECTION : LETTRE D'INFORMATION (Newsletter)                            --}}
    {{-- ---------------------------------------------------------------------- --}}
    <!--section aria-labelledby="t-nl" class="border-t border-line bg-mist py-12">
      <div class="mx-auto max-w-7xl px-5 lg:px-8 flex flex-wrap items-center justify-between gap-x-8 gap-y-4">
        <div>
          <h2 id="t-nl" class="font-serif text-2xl font-semibold text-ink">{{ $t('Restez informés', 'Stay informed') }} </h2>
          <p class="mt-1 text-ink/70">{{$t('Recevez par e-mail les actualités de l’OAAT.','Receive OAAT news by email.' )}} </p>
        </div>
        <a class="font-semibold text-lake bg-[linear-gradient(currentColor,currentColor)] bg-[length:0%_2px] bg-[position:0_100%] bg-no-repeat pb-0.5 transition-[background-size] duration-300 hover:bg-[length:100%_2px]" href="mailto:oaatrdc2000@gmail.com?subject=Abonnement%20%C3%A0%20la%20lettre%20d%E2%80%99information&amp;body=Bonjour%2C%0A%0AJe%20souhaite%20recevoir%20la%20lettre%20d%E2%80%99information%20de%20l%E2%80%99OAAT.%0A%0AMerci%2C" data-href-fr="mailto:oaatrdc2000@gmail.com?subject=Abonnement%20%C3%A0%20la%20lettre%20d%E2%80%99information&amp;body=Bonjour%2C%0A%0AJe%20souhaite%20recevoir%20la%20lettre%20d%E2%80%99information%20de%20l%E2%80%99OAAT.%0A%0AMerci%2C" data-href-en="mailto:oaatrdc2000@gmail.com?subject=Newsletter%20subscription&amp;body=Hello%2C%0A%0AI%20would%20like%20to%20receive%20the%20OAAT%20newsletter.%0A%0AThank%20you%2C"><span data-en="Subscribe to the newsletter">S’abonner à la lettre d’information</span> →</a>
      </div>
    </section-->

@endsection

{{-- oaat.js gère l'ensemble des interactions de la page (progression, langue…). --}}
@push('scripts')
    <script src="{{ asset('js/oaat.js') }}" defer></script>
@endpush
