{{--
    _actualites_feed.blade.php â€” Flux d'articles (une + groupes annÃ©es + vide).
    â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    Contrat DOM JS Â§26 : #une, #a{N}, article[data-cat][data-q], .yg, #em.
    Conforme Ã  la maquette actualites.html.

    Variables :
        $actualites   Collection<Actuality>
        $locale       string
        $t            helper fn($fr, $en)
--}}
@php
    $i = 0;
    $arts = $actualites ?? collect();
    $hasAny = $arts->isNotEmpty();
    $first  = $hasAny ? $arts->shift() : null;
    $groups = $arts->groupBy(fn ($a) => $a->published_at?->year);
@endphp

<section id="feed">
@if ($first)
    @php $i++; $c1 = $first->getFirstMediaUrl('cover', 'card'); @endphp
    <div id="une" class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-24">
        <article id="a{{ $i }}" data-r
                 data-cat="{{ $first->category?->value ?? '' }}"
                 data-q="{{ $first->normalizedQuery($locale) }}"
                 class="group relative grid items-center lg:grid-cols-12">
            <div class="relative overflow-hidden bg-mist lg:col-span-8 lg:col-start-1 lg:row-start-1">
                <div data-w>
                    @if (filled($c1))
                        <img src="{{ $c1 }}" alt="" data-px
                             class="aspect-[16/11] w-full scale-[1.12] object-cover will-change-transform">
                    @else
                        <img data-ph="Actu Une|260" alt="" data-px
                             class="aspect-[16/11] w-full scale-[1.12] object-cover will-change-transform">
                    @endif
                </div>
                <span class="absolute left-0 top-6 bg-ochre px-4 py-2 text-xs font-bold uppercase tracking-[.18em] text-deep">
                    {{ $t('Ã€ la une', 'Featured') }}
                </span>
            </div>
            <div class="relative z-10 border border-line bg-white p-8 shadow-[0_30px_60px_-30px_rgba(11,37,69,.35)] lg:col-span-6 lg:col-start-7 lg:row-start-1 lg:mt-32 lg:p-12">
                <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold uppercase tracking-[.18em]">
                    @if ($first->category)
                        <span class="inline-flex items-center gap-2 text-ink/70">
                            <i class="h-2 w-2 bg-current"></i>
                            <span>{{ $first->category->getLabel() }}</span>
                        </span>
                    @endif
                    @php $d1 = $first->published_at; @endphp
                    @if ($d1)
                        <time datetime="{{ $d1->format('Y') }}" class="text-ink/45">{{ $d1->isoFormat($locale === 'en' ? 'MMMM YYYY' : 'MMMM YYYY') }}</time>
                    @endif
                </p>
                <h2 class="mt-4 font-serif text-3xl font-semibold leading-[1.1] text-ink md:text-[2.6rem]">
                    <a href="{{ route('actualites.show', [$locale, $first->slug]) }}"
                       class="underline-offset-4 transition hover:text-lake hover:underline">
                        {{ $first->getTranslation('title', $locale) ?: $first->getTranslation('title', 'fr') }}</a>
                </h2>
                <p class="mt-5 leading-relaxed text-ink/75">{{ $first->excerpt($locale) }}</p>
                <div class="relative mt-8 flex flex-wrap items-center gap-6">
                    <a href="{{ route('actualites.show', [$locale, $first->slug]) }}"
                       class="inline-flex items-center gap-2 font-semibold text-lake underline-offset-4 hover:underline">
                        <span>{{ $t("Lire l'article", 'Read the article') }}</span>
                        <span class="transition group-hover:translate-x-1" aria-hidden="true">â†’</span>
                    </a>
                    <button type="button" data-id="a{{ $i }}"
                            class="cp inline-flex items-center gap-2 text-sm text-ink/60 transition hover:text-lake"
                            aria-label="{{ $t('Copier le lien', 'Copy link') }}">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/>
                            <path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>
                        </svg>
                        <span class="sr-only">{{ $t('Copier le lien', 'Copy link') }}</span>
                    </button>
                </div>
            </div>
        </article>
    </div>
@endif

@forelse ($groups as $year => $items)
    <div class="yg">
        <hr class="border-line">
        <h2 id="y{{ $year }}" class="flex items-center gap-4 text-xs font-semibold text-ink/45 uppercase tracking-[.18em]">
            <span>{{ $year }}</span>
            <span class="flex-1 border-t border-line" aria-hidden="true"></span>
        </h2>
        <div class="mt-8 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $actu)
                @php $i++; $cu = $actu->getFirstMediaUrl('cover', 'card'); $d = $actu->published_at; @endphp
                <article id="a{{ $i }}" data-r
                    data-cat="{{ $actu->category?->value ?? '' }}"
                    data-q="{{ $actu->normalizedQuery($locale) }}"
                    class="group">
                    <div class="overflow-hidden bg-mist">
                        <div data-w>
                            @if (filled($cu))
                                <img src="{{ $cu }}"
                                        alt="{{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}"
                                        loading="lazy"
                                        class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105">
                            @else
                                <img data-ph="Actu {{ $i }}|175"
                                        alt="{{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}"
                                        loading="lazy"
                                        class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105">
                        </div>
                    </div>
                    <div class="mt-6">
                        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold uppercase tracking-[.18em]">
                            @if ($actu->category)
                                <span class="inline-flex items-center gap-2 text-ink/70">
                                    <i class="h-2 w-2 bg-current"></i>
                                    <span>{{ $actu->category->getLabel() }}</span>
                                </span>
                            @endif
                            @if ($d)
                                <time datetime="{{ $d->format('Y') }}" class="text-ink/45">{{ $d->isoFormat($locale === 'en' ? 'MMMM YYYY' : 'MMMM YYYY') }}</time>
                            @endif
                        </p>
                        <h3 class="mt-3 font-serif text-2xl font-semibold leading-snug text-ink transition group-hover:text-lake md:text-[1.75rem]">
                            <a href="{{ route('actualites.show', [$locale, $actu->slug]) }}"
                                class="underline-offset-4 hover:underline">
                                {{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}</a>
                        </h3>
                        <p class="mt-4 leading-relaxed text-ink/75">{{ $actu->excerpt($locale) }}</p>
                        <div class="mt-6 flex flex-wrap items-center gap-6">
                            <a href="{{ route('actualites.show', [$locale, $actu->slug]) }}"
                                class="inline-flex items-center gap-2 font-semibold text-lake underline-offset-4 hover:underline">
                                <span>{{ $t("Lire l'article", 'Read the article') }}</span>
                                <span class="transition group-hover:translate-x-1" aria-hidden="true">→</span>
                            </a>
                            <button type="button" data-id="a{{ $i }}"
                                    class="cp inline-flex items-center gap-2 text-sm text-ink/60 transition hover:text-lake"
                                    aria-label="{{ $t('Copier le lien', 'Copy link') }}">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/>
                                    <path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>
                                </svg>
                                <span class="sr-only">{{ $t('Copier le lien', 'Copy link') }}</span>
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>

@endforelse

</section>

{{-- État vide (affiché par JS quand aucun article ne correspond aux filtres) --}}
<div id="em" class="hidden py-20 text-center">
    <p class="font-serif text-2xl text-ink/40">{{ $t('Aucun article ne correspond à vos critères.', 'No articles match your criteria.') }}</p>
    <p class="mt-2 text-sm text-ink/35">{{ $t('Essayez de modifier vos filtres ou votre recherche.', 'Try changing your filters or search terms.') }}</p>
    <button type="button" class="mt-6 border border-lake px-5 py-2.5 text-sm font-semibold text-lake transition hover:bg-lake hover:text-white">
        {{ $t('Réinitialiser les filtres', 'Reset filters') }}
    </button>
</div>

@if (!$hasAny && $groups->isEmpty())
    <p class="py-20 text-center text-sm italic text-ink/40">{{ $t('Aucune actualité publiée pour le moment.', 'No news published yet.') }}</p>
@endif
