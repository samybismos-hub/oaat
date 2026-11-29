{{--
    _actualites_hero.blade.php — Héro de la page actualités (pages/actualites-index).
    ───────────────────────────────────────────────────────────────
    Reproduit la maquette actualites.html : fil d'Ariane, « Salle de presse »,
    grand titre, intro, compteur + pills années, carte contact presse.
    Variables : $compteurs, $years, $settings, $locale, $t.
--}}
<section id="top" class="relative overflow-hidden border-b border-line bg-white">

    <div class="h-2 bg-[repeating-linear-gradient(90deg,#B9C5D3_0_1px,transparent_1px_16px)] opacity-70" aria-hidden="true"></div>

    <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full opacity-20" viewBox="0 0 1440 800"
         preserveAspectRatio="none" fill="none" stroke="#E3A82B" stroke-width="1.3" aria-hidden="true">
        <path pathLength="1" stroke-dasharray="1" stroke-dashoffset="1"
              class="animate-dash motion-reduce:animate-none" d="M-20 600C220 520 380 690 640 600S1060 470 1460 560"/>
        <path pathLength="1" stroke-dasharray="1" stroke-dashoffset="1"
              class="animate-dash motion-reduce:animate-none" style="animation-delay:.5s" d="M-20 650C240 580 400 730 680 650S1080 530 1460 610"/>
        <path pathLength="1" stroke-dasharray="1" stroke-dashoffset="1"
              class="animate-dash motion-reduce:animate-none" style="animation-delay:1s" d="M-20 700C260 640 420 770 700 700S1100 590 1460 660"/>
        <path pathLength="1" stroke-dasharray="1" stroke-dashoffset="1"
              class="animate-dash motion-reduce:animate-none" style="animation-delay:1.5s" d="M-20 550C200 470 360 640 620 550S1040 420 1460 510"/>
    </svg>

    <div class="relative z-10 mx-auto max-w-7xl px-5 pb-16 pt-8 lg:px-8 lg:pb-24">

        {{-- Fil d'Ariane --}}
        <nav aria-label="{{ $t("Fil d'Ariane", 'Breadcrumb') }}" class="flex flex-wrap items-center gap-2 text-sm text-ink/60">
            <a href="{{ route('accueil', ['locale' => $locale]) }}" class="transition hover:text-lake">{{ $t('Accueil', 'Home') }}</a>
            <span aria-hidden="true">›</span>
            <span class="text-ink">{{ $t('Actualités', 'News') }}</span>
        </nav>

        <div class="mt-12 grid gap-12 lg:grid-cols-12 lg:items-end">

            {{-- Colonne principale : titre + compteurs + pills années --}}
            <div class="lg:col-span-8">

                <p class="text-xs font-semibold uppercase tracking-[.18em] text-lake">{{ $t('Salle de presse', 'Newsroom') }}</p>

                <h1 class="mt-5 font-serif text-[length:clamp(3.75rem,11vw,9.5rem)] font-semibold leading-[.92] tracking-tight text-ink">
                    {{ $t('Actualités', 'News') }}
                </h1>

                <p class="mt-8 max-w-xl text-lg leading-relaxed text-ink/70">
                    {{ $t("Réalisations, partenariats et événements : l'action de l'OAAT à l'Est de la RD Congo, de 1995 à aujourd'hui.",
                          'Achievements, partnerships and events: OAAT\'s work in eastern DR Congo, from 1995 to today.') }}
                </p>

                {{-- Compteur + pills années --}}
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <span class="mr-2 text-sm text-ink/55">
                        <span data-n="{{ $compteurs['articles'] }}">{{ $compteurs['articles'] }}</span>
                        {{ $t('articles depuis', 'articles since') }}
                        {{ $compteurs['annee_debut'] ?? '—' }}
                    </span>
                    @foreach ($years as $year)
                        <a href="#y{{ $year }}"
                           class="border border-line bg-white px-3.5 py-1.5 text-sm font-medium text-ink/70 transition hover:border-lake hover:bg-lake hover:text-white">
                            {{ $year }}
                        </a>
                    @endforeach
                </div>

            </div>

            {{-- Colonne droite : carte contact presse --}}
            <div class="lg:col-span-4">
                <div class="border-l-4 border-ochre bg-mist p-7">
                    <p class="text-xs font-semibold uppercase tracking-[.18em] text-ink/55">
                        {{ $t('Contact presse', 'Press contact') }}
                    </p>
                    <p class="mt-3 font-serif text-xl font-semibold text-ink">Ir Roger Manema Cirhahingirwa</p>
                    <p class="text-sm text-ink/65">{{ $t('Représentant national', 'National Representative') }}</p>
                    <a class="mt-4 block text-sm font-semibold text-lake underline-offset-4 hover:underline"
                       href="mailto:{{ $settings?->email ?? 'oaatrdc2000@gmail.com' }}">
                        {{ $settings?->email ?? 'oaatrdc2000@gmail.com' }}
                    </a>
                    @php
                    $mf = 'mailto:oaatrdc2000@gmail.com?subject=Demande%20de%20kit%20m%C3%A9dia%20%E2%80%94%20OAAT&body=Bonjour%2C%0A%0APourriez-vous%20nous%20transmettre%20le%20kit%20m%C3%A9dia%20de%20l%E2%80%99OAAT%20%28pr%C3%A9sentation%2C%20logo%2C%20photographies%29%20%3F%0A%0AM%C3%A9dia%20%3A%0AContact%20%3A%0A%0AMerci%20d%E2%80%99avance%2C';
                    $me = 'mailto:oaatrdc2000@gmail.com?subject=Press%20kit%20request%20%E2%80%94%20OAAT&body=Hello%2C%0A%0ACould%20you%20please%20send%20us%20OAAT%E2%80%99s%20press%20kit%20%28presentation%2C%20logo%2C%20photographs%29%3F%0A%0AMedia%20outlet%3A%0AContact%3A%0A%0AThank%20you%2C';
                    @endphp
                    <!--a class="mt-2 inline-block text-sm font-semibold text-lake underline-offset-4 hover:underline"
                       href="{{ $locale === 'en' ? $me : $mf }}"
                       data-href-fr="{{ $mf }}" data-href-en="{{ $me }}">
                        {{ $t('Demander le kit média →', 'Request the press kit →') }}
                    </a-->
                </div>
            </div>

        </div>

    </div>
</section>
