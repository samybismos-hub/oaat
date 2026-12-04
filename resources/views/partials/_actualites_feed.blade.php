@php
    $i = 0;
    $arts = $actualites ?? collect();
    $hasAny = $arts->isNotEmpty();
    $first  = $hasAny ? $arts->shift() : null;
    $groups = $arts->groupBy(fn ($a) => $a->published_at?->year);
@endphp

<main id="feed">
    @if ($first)
        @php $i++; $c1 = $first->getFirstMediaUrl('cover', 'card'); @endphp
        <!-- Article à la Une -->
        <section id="une" class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-24">
        <article id="a{{ $i }}"
                data-cat="{{ $first->category?->value ?? '' }}"
                data-q="{{ $first->normalizedQuery($locale) }}"
                class="group/a relative grid items-center lg:grid-cols-12">
            <div class="relative overflow-hidden bg-mist lg:col-span-8 lg:col-start-1 lg:row-start-1">
            <div data-w>
                @if (filled($c1))
                    <img data-px src="{{ $c1 }}" alt="" class="aspect-[16/11] w-full scale-[1.12] object-cover will-change-transform">
                @else
                    <img data-px data-ph="Actu Une|260" alt="" class="aspect-[16/11] w-full scale-[1.12] object-cover will-change-transform">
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
                        <span>{{ $first->category->getLabelFor($locale) }}</span>
                    </span>
                @endif
                @php $d1 = $first->published_at; @endphp
                @if ($d1)
                    <time datetime="{{ $d1->format('Y') }}" class="text-ink/45">
                        {{ $d1->isoFormat($locale === 'en' ? 'MMMM YYYY' : 'MMMM YYYY') }}
                    </time>
                @endif

            </p>
            <h2 class="mt-4 font-serif text-3xl font-semibold leading-[1.1] text-ink md:text-[2.6rem]">
                {{ $first->getTranslation('title', $locale) ?: $first->getTranslation('title', 'fr') }}
            </h2>
            <p class="mt-5 leading-relaxed text-ink/75" >{{ $first->summary($locale) }}</p>
            <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3">
                <a href="{{ route('projets.index', ['locale' => $locale]) }}" class="relative overflow-hidden before:absolute before:inset-y-0 before:-left-full before:w-1/2 before:-skew-x-12 before:bg-white/40 before:transition-all before:duration-700 hover:before:left-[150%] bg-lake px-7 py-3.5 font-semibold text-white transition hover:bg-deep">{{ $t('Voir les projets à financer', 'View projects to fund') }}</a>
                <a href="{{ route('contact', ['locale' => $locale]) }}" class="font-semibold text-lake underline-offset-4 hover:underline">{{ $t('Nous contacter', 'Contact us') }}</a>
                <button type="button" data-id="a1" class="cp inline-flex items-center gap-2 text-sm text-ink/60 transition hover:text-lake">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 007.07 0l3-3a5 5 0 00-7.07-7.07l-1.5 1.5M14 11a5 5 0 00-7.07 0l-3 3a5 5 0 007.07 7.07l1.5-1.5"/></svg>
                <span>{{ $t('Copier le lien', 'Copy link') }}</span>
                </button>
            </div>
            </div>
        </article>
        </section>
    @endif


        <!-- Flux d'Articles par Année -->
    <section class="mx-auto max-w-7xl px-5 pb-24 lg:px-8">
        @forelse ($groups as $year => $items)
            <div id="y{{ $year }}" class="yg group/y scroll-mt-40 grid gap-8 border-t border-line py-14 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-3">
                <p class="font-serif text-6xl font-semibold leading-none text-transparent [-webkit-text-stroke:1.5px_#17508F] transition-colors duration-500 group-hover/y:text-lake/10 lg:sticky lg:top-40 lg:text-7xl xl:text-8xl" aria-hidden="true">{{ $year }}</p>
                <h2 class="sr-only">{{ $year }}</h2>
                </div>
                <div class="grid gap-14 lg:col-span-9">
                @foreach ($items as $actu)
                    @php $i++; $cu = $actu->getFirstMediaUrl('cover', 'card'); $d = $actu->published_at; @endphp
                    <article id="a{{ $i }}" data-r
                                data-cat="{{ $actu->category?->value ?? '' }}" class="group/a scroll-mt-40 md:grid md:grid-cols-5 md:gap-10">
                        <div class="md:col-span-2">
                            <div class="overflow-hidden bg-mist">
                                <div data-w>
                                    @if (filled($cu))
                                        <img src="{{ $cu }}"
                                            alt="{{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}"
                                            loading="lazy"
                                            class="aspect-[4/3] w-full object-cover transition duration-700 group-hover/a:scale-105">
                                    @else
                                        <img data-ph="Actu {{ $i }}|175"
                                            alt="{{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}"
                                            loading="lazy"
                                            class="aspect-[4/3] w-full object-cover transition duration-700 group-hover/a:scale-105">
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 md:mt-0 md:col-span-3">
                            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold uppercase tracking-[.18em]">
                                @if ($actu->category)
                                    <span class="inline-flex items-center gap-2 text-lake">
                                        <i class="h-2 w-2 bg-current"></i>
                                        <span>{{ $actu->category->getLabelFor($locale) }}</span>
                                    </span>
                                @endif
                                @if ($d)
                                    <time datetime="{{ $d->format('Y') }}" class="text-ink/45">{{ $d->isoFormat($locale === 'en' ? 'MMMM YYYY' : 'MMMM YYYY') }}</time>
                                @endif
                            </p>
                            <h3 class="mt-3 font-serif text-2xl font-semibold leading-snug text-ink transition group-hover/a:text-lake md:text-[1.75rem]" >
                                {{ $actu->getTranslation('title', $locale) ?: $actu->getTranslation('title', 'fr') }}
                            </h3>
                            <p class="mt-4 leading-relaxed text-ink/75">{{ $actu->summary($locale) }}</p>

                            <div class="mt-6 flex flex-wrap items-center gap-6">
                                <a href="{{ route('actualites.show', [$locale, $actu->slug]) }}" class="inline-flex items-center gap-2 font-semibold text-lake underline-offset-4 hover:underline">
                                    <span>{{ $t("Lire l'article", 'Read the article') }}</span>
                                    <span class="transition group-hover/a:translate-x-1" aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
                </div>
            </div>
        @empty
            <div id="em" class="py-20 text-center">
                <p class="font-serif text-2xl text-ink/40">{{ $t('Aucun article n\'a été publié pour le moment.', 'No articles have been published yet.') }}</p>
            </div>
        @endforelse
    </section>
</main>



{{-- État vide (affiché par JS quand aucun article ne correspond aux filtres) --}}
<div id="em" class="hidden py-20 text-center">
    <p class="font-serif text-2xl text-ink/40">{{ $t('Aucun article ne correspond à vos critères.', 'No articles match your criteria.') }}</p>
    <p class="mt-2 text-sm text-ink/35">{{ $t('Essayez de modifier vos filtres ou votre recherche.', 'Try changing your filters or search terms.') }}</p>
    <button type="button" class="mt-6 border border-lake px-5 py-2.5 text-sm font-semibold text-lake transition hover:bg-lake hover:text-white">
        {{ $t('Réinitialiser les filtres', 'Reset filters') }}
    </button>
</div>

@if(!$arts)
    <h1> Bonjour les grands amis</h1>
@endif

