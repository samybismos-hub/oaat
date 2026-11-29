{{--
    _actualites_feed.blade.php — Flux d'articles complet (une + groupes années + vide).
    ───────────────────────────────────────────────────────────────
    Contrat DOM JS §26 : #feed, #une, .yg, article[data-cat][data-q], #a{N}, #em.
    Variables : $actualites (Collection depuis le contrôleur), $locale, $t.
--}}
<section id="feed" class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
@php
    $i = 0;
    $arts = $actualites ?? collect();
    $hasAny = $arts->isNotEmpty();
    $first  = $hasAny ? $arts->shift() : null;
    $groups = $arts->groupBy(fn ($a) => $a->published_at?->year);
@endphp
@if ($first)
    @php $i++; $c1 = $first->getFirstMediaUrl('cover', 'card'); @endphp
    <div id="une">
        <article id="a{{ $i }}" data-cat="{{ $first->category?->value ?? '' }}"
                 data-q="{{ $first->normalizedQuery($locale) }}"
                 class="group mb-14 grid gap-8 lg:grid-cols-12 lg:items-center">
            <div class="relative overflow-hidden lg:col-span-6">
                @if (filled($c1))
                    <img src="{{ $c1 }}" alt="" data-px
                         class="w-full scale-112 object-cover transition duration-700 group-hover:scale-105"
                         style="aspect-ratio:16/10; min-height:280px;">
                @else
                    <img data-ph="Actu Une|280" alt="" data-px
                         class="w-full scale-112 object-cover transition duration-700"
                         style="aspect-ratio:16/10; min-height:280px;">
                @endif
            </div>
            <div class="lg:col-span-5 lg:col-start-8">
                @if ($first->category)
                    <span class="inline-block rounded-full border border-current px-3 py-0.5 text-xs font-semibold uppercase tracking-wider text-lake">{{ $first->category->getLabel() }}</span>
                @endif
                @php $d1 = $first->published_at; @endphp
                @if ($d1)
                    <p class="mt-3 text-sm font-semibold text-moss/80"><i class="not-italic">{{ ucfirst($d1->isoFormat($locale === 'en' ? 'MMMM D, YYYY' : 'D MMMM YYYY')) }}</i></p>
                @endif
                <h2 class="mt-2 font-serif text-3xl font-semibold leading-snug text-ink">
                    <a href="{{ route('actualites.show', [$locale, $first->slug]) }}" class="underline-offset-4 transition hover:text-lake hover:underline">
                        {{ $first->getTranslation('title', $locale) ?: $first->getTranslation('title', 'fr') }}</a>
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-ink/65">{{ $first->excerpt($locale) }}</p>
                <div class="mt-5 flex items-center gap-4">
                    <a href="{{ route('actualites.show', [$locale, $first->slug]) }}" class="font-semibold text-lake underline-offset-4 hover:underline">{{ $t("Lire l'article →", 'Read the article →') }}</a>
                    <button type="button" class="cp text-sm text-ink/45 transition hover:text-lake" data-id="a{{ $i }}" aria-label="{{ $t('Copier le lien', 'Copy link') }}">
                        <svg viewBox="0 0 24 24" class="inline h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>
                        </svg>
                    </button>
                </div>
            </div>
        </article>
    </div>
@endif
@forelse ($groups as $year => $items)
    <div class="yg">
        <h2 id="y{{ $year }}" class="relative mb-6 text-xs font-semibold uppercase tracking-[.2em] text-ink/30">
            <span class="relative z-10 bg-white pr-4">{{ $year }}</span>
            <span class="absolute inset-x-0 top-1/2 -translate-y-1/2 border-t border-line" aria-hidden="true"></span>
        </h2>
        <div class="mb-12 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $actu)
                @php $i++; $cu = $actu->getFirstMediaUrl('cover', 'card'); @endphp
                <article id="a{{ $i }}" data-cat="{{ $actu->category?->value ?? '' }}"
                         data-q="{{ $actu->normalizedQuery($locale) }}" class="group flex flex-col">
                    @php $d = $actu->published_at; @endphp
                    <div class="overflow-hidden">
                        @if (filled($cu))
                            <img src="{{ $cu }}" alt="{{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}"
                                 class="aspect-[16/10] w-full object-cover transition duration-700 group-hover:scale-105">
                        @else
                            <img data-ph="Actu {{ $i }}|175"
                                 alt="{{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}"
                                 class="aspect-[16/10] w-full object-cover transition duration-700 group-hover:scale-105">
                        @endif
                    </div>
                    <p class="mt-4 flex items-center gap-2 text-xs font-semibold">
                        @if ($actu->category)
                            <span class="rounded-full border border-current px-2.5 py-0.5 uppercase tracking-wider text-lake">{{ $actu->category->getLabel() }}</span>
                        @endif
                        @if ($d)
                            <i class="not-italic text-ink/50">{{ ucfirst($d->isoFormat($locale === 'en' ? 'MMM D, YYYY' : 'D MMM YYYY')) }}</i>
                        @endif
                    </p>
                    <h3 class="mt-1 font-serif text-lg font-semibold leading-snug text-ink">
                        <a href="{{ route('actualites.show', [$locale, $actu->slug]) }}" class="underline-offset-4 transition hover:text-lake hover:underline">
                            {{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}</a>
                    </h3>
                    <p class="mt-2 grow text-sm text-ink/65">{{ $actu->excerpt($locale) }}</p>
                    <div class="mt-4 flex items-center gap-4 text-sm">
                        <a href="{{ route('actualites.show', [$locale, $actu->slug]) }}" class="font-semibold text-lake underline-offset-4 hover:underline">{{ $t('Lire →', 'Read →') }}</a>
                        <button type="button" class="cp text-ink/45 transition hover:text-lake" data-id="a{{ $i }}" aria-label="{{ $t('Copier le lien', 'Copy link') }}">
                            <svg viewBox="0 0 24 24" class="inline h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>
                            </svg>
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
@empty
@endforelse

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
</section>