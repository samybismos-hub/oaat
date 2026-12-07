{{--
    _documents_extra.blade.php — Bas de la page Documents (pages/documents-index).
    ─────────────────────────────────────────────────────────────────────────────
    Regroupe les deux sections de fin de maquette (Documents.html) :
      · « Autres ressources » (l.416-444) — trois cartes de renvoi vers les
        pages Projets, Galerie et Actualités ;
      · « Un document est introuvable ? » (l.446-457) — appel à l'action #aide.
    Les chiffres de la carte Projets sont comptés en SQL par le contrôleur
    (PATTERNS §2, §9) ; l'adresse de l'appel à l'action vient des réglages du
    site (Setting::email), avec repli sur la maquette.

    Variables :
        $compteursProjets  array{total:int, realises:int, a_financer:int}
        $settings          (Setting|null)
        $locale            (string)
        $t                 (helper)
--}}
@php
    $mailto = $settings?->email ?: 'oaatrdc2000@gmail.com';
@endphp

{{-- ═══════ AUTRES RESSOURCES ═══════════════════════════════════════════════ --}}
<section class="border-t border-line bg-mist py-16">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">

        <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Autres ressources', 'More resources') }}</h2>

        <div class="mt-8 grid gap-6 md:grid-cols-3">

            {{-- Carte Projets --}}
            <a href="{{ route('projets.index', ['locale' => $locale]) }}"
               class="group flex flex-col border border-line bg-white p-6 transition duration-300 hover:border-lake hover:shadow-md">
                <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $t('Projets', 'Projects') }}</p>
                <h3 class="mt-3 font-serif text-xl font-semibold text-ink">{{ $t('Les projets en ligne', 'Projects online') }}</h3>
                <p class="mt-2 grow text-[15px] leading-relaxed text-ink/70">
                    {{ $t(
                        "{$compteursProjets['total']} fiches : {$compteursProjets['realises']} projets réalisés et {$compteursProjets['a_financer']} projets à financer.",
                        "{$compteursProjets['total']} sheets: {$compteursProjets['realises']} completed projects and {$compteursProjets['a_financer']} projects to fund.",
                    ) }}
                </p>
                <span class="mt-4 text-sm font-semibold text-lake">
                    {{ $t('Parcourir les projets', 'Browse the projects') }}
                    <span class="inline-block transition group-hover:translate-x-1" aria-hidden="true">→</span>
                </span>
            </a>

            {{-- Carte Galerie --}}
            <a href="{{ route('galerie.index', ['locale' => $locale]) }}"
               class="group flex flex-col border border-line bg-white p-6 transition duration-300 hover:border-lake hover:shadow-md">
                <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $t('Galerie', 'Gallery') }}</p>
                <h3 class="mt-3 font-serif text-xl font-semibold text-ink">{{ $t('Photographies et médias', 'Photographs and media') }}</h3>
                <p class="mt-2 grow text-[15px] leading-relaxed text-ink/70">
                    {{ $t("La médiathèque de l'OAAT, avec recherche et filtres.", 'OAAT’s media library, with search and filters.') }}
                </p>
                <span class="mt-4 text-sm font-semibold text-lake">
                    {{ $t('Ouvrir la galerie', 'Open the gallery') }}
                    <span class="inline-block transition group-hover:translate-x-1" aria-hidden="true">→</span>
                </span>
            </a>

            {{-- Carte Actualités --}}
            <a href="{{ route('actualites.index', ['locale' => $locale]) }}"
               class="group flex flex-col border border-line bg-white p-6 transition duration-300 hover:border-lake hover:shadow-md">
                <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $t('Actualités', 'News') }}</p>
                <h3 class="mt-3 font-serif text-xl font-semibold text-ink">{{ $t('Salle de presse', 'Newsroom') }}</h3>
                <p class="mt-2 grow text-[15px] leading-relaxed text-ink/70">
                    {{ $t("Communiqués, nouvelles des projets et lettre d'information.", 'Press releases, project news and newsletter.') }}
                </p>
                <span class="mt-4 text-sm font-semibold text-lake">
                    {{ $t('Lire les actualités', 'Read the news') }}
                    <span class="inline-block transition group-hover:translate-x-1" aria-hidden="true">→</span>
                </span>
            </a>
        </div>
    </div>
</section>

{{-- ═══════ UN DOCUMENT EST INTROUVABLE ? (#aide) ═══════════════════════════ --}}
<section id="aide" class="scroll-mt-32 border-t border-line bg-white py-16">
    <div class="mx-auto grid max-w-7xl gap-8 px-5 lg:grid-cols-[1fr_auto] lg:items-center lg:px-8">
        <div>
            <h2 class="font-serif text-3xl font-semibold text-ink">{{ $t('Un document est introuvable ?', 'Can’t find a document?') }}</h2>
            <p class="mt-4 max-w-[68ch] text-[17px] leading-relaxed text-ink/75">
                {{ $t(
                    "Rapports, conventions, copies certifiées conformes des pièces légales ou photographies : écrivez-nous en précisant votre besoin et l'usage prévu.",
                    'Reports, agreements, certified copies of legal documents or photographs: write to us stating your need and intended use.',
                ) }}
            </p>
        </div>
        <a class="bg-lake px-7 py-3.5 text-center font-semibold text-white transition hover:bg-deep"
           href="{{ route('contact', ['locale' => $locale, 'objet' => 'i']) }}">{{ $t('Nous écrire', 'Write to us') }}</a>
    </div>
</section>
