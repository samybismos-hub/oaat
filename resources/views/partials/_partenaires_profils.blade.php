{{--
    _partenaires_profils.blade.php — Grille des profils partenaires + filtres + pagination.
    ──────────────────────────────────────────────────────────────────────────────────
    Variables (depuis PartenaireController@index, passées explicitement par
    pages/partenaires.blade.php) :
        $locale              string — 'fr'|'en'
        $t                   callable — $t(fr, en)
        $partenaires         Collection<Partner> — tous les partenaires, triés par name
        $compteurs           array — total, projets, types (PATTERNS §9)
        $categories          array — [{value, label, labelEn, count}] prêt pour la vue
        $categoriesCompteurs array<string, int> — compteur par catégorie (clés PartnerCategory::value)
        $statsPart           array<int, array> — stats par partenaire indexé par id (inclut slug, catLabel, catValue, desc, searchableText, projetsTake, projetsRestants, initials, websiteUrl)
        $perPage             int — nb partenaires par page (config)
        $totalPages          int — nb total de pages
        $maxProjectsListed   int — nb max de projets listés par partenaire (config)
    Contrats DOM (JS §27-28) :
        #gr         grille des cartes partenaires .pc
        #pt         tablist (filtres catégorie)
        #q          input recherche
        #rc         compteur résultats
        #rr         texte « Affichage de X–Y sur N »
        #em         état vide
        #pgn        pagination (#pp, .pn, #pnx)
        Je ne veux pas des [data-en]   traduction inline (compat JS, pas de nouveaux)
--}}
<section id="profils" aria-labelledby="t-prof" class="py-16 md:py-24">

      <!-- En-tête de section -->
      <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <div class="max-w-3xl" data-r>
          <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $t('Profiles', 'Profiles') }}</p>
          <h2 class="mt-3 font-serif text-3xl font-semibold leading-tight text-ink md:text-5xl" id="t-prof">{{ $t('Ils ont réalisé des projets avec nous','They have delivered projects with us') }}</h2>
        </div>
      </div>

      <!-- Barre de filtres par catégorie & recherche (Sticky) -->
      <div id="fb" class="sticky top-[60px] z-30 mt-10 border-y border-line bg-white/95 backdrop-blur print:static">
        <div class="mx-auto max-w-7xl px-5 lg:px-8 flex flex-wrap items-center justify-between gap-x-6">


          <!-- Onglets de filtrage -->
          <div id="pt" role="tablist" class="flex overflow-x-auto">
            <button type="button" role="tab" data-c="" class="tb whitespace-nowrap border-b-2 border-transparent px-4 py-3.5 text-sm font-semibold text-ink/70 transition hover:text-lake first:pl-0"><span>{{ $t('Tous', 'All') }}</span> <span class="cnt font-normal text-ink/45">{{ $compteurs['total'] ?? 0 }}</span></button>
            @foreach ($categories as $cat)
                <button type="button" role="tab" data-c="{{ $cat['value'] }}"{{ $cat['count'] === 0 ? ' disabled' : '' }} class="tb whitespace-nowrap border-b-2 border-transparent px-4 py-3.5 text-sm font-semibold text-ink/70 transition hover:text-lake first:pl-0{{ $cat['count'] === 0 ? ' opacity-40 pointer-events-none' : '' }}"><span>{{ $cat['label'] }}</span> <span class="cnt font-normal text-ink/45">{{ $cat['count'] }}</span></button>
            @endforeach
          </div>

          <!-- Compteur & champ de recherche -->
          <div class="flex w-full items-center gap-4 pb-3 sm:w-auto sm:py-2">
            <p id="rc" class="whitespace-nowrap text-sm text-ink/60" aria-live="polite">{{ $compteurs['total'] ?? 0 }} {{ $t('partenaires', 'partners') }}</p>
            <label class="relative block grow sm:grow-0">
              <svg viewBox="0 0 24 24" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink/50" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="M21 21l-4-4"/>
              </svg>
              <input id="q" type="search" aria-label="Rechercher" placeholder="Rechercher un partenaire…" data-fr-ph="Rechercher un partenaire…" data-en-ph="Search a partner…" class="h-10 w-full border border-line pl-9 pr-3 text-sm outline-none transition focus:border-lake focus:ring-4 focus:ring-lake/15 sm:w-60">
            </label>
          </div>
        </div>
      </div>

      <!-- Conteneur de la grille, état vide et pagination -->
      <div class="mx-auto max-w-7xl px-5 lg:px-8">

        <!-- Grille des fiches partenaires -->
        <div id="gr" data-ps="{{ $perPage }}" class="mt-10 grid scroll-mt-40 gap-6 lg:grid-cols-2">

          @forelse ($partenaires as $partner)
            @php $s = $statsPart[$partner->id] ?? []; @endphp
          <article id="r-{{ $s['slug'] }}" class="pc flex min-w-0 scroll-mt-32 flex-col border border-line bg-white p-6 transition duration-300 hover:border-lake hover:shadow-lg md:p-8" data-r data-c="{{ $s['catValue'] }}" data-q="{{ $s['searchableText'] }}">

            <div class="flex items-center gap-5">
              <a href="{{ $s['websiteUrl'] ?? '#' }}" target="_blank" rel="noopener noreferrer" tabindex="-1" aria-hidden="true" class="shrink-0 transition hover:opacity-75">
                @php $logoUrl = $partner->getFirstMediaUrl('logo', 'thumb'); @endphp
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="" loading="lazy" class="h-16 w-16 shrink-0 object-contain">
                @else
                <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28207%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3E{{ $s['initials'] }}%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-16 w-16 shrink-0 object-contain">
                @endif
              </a>
              <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-lake">{{ $s['catLabel'] }}</p>
                <h2 class="mt-1 break-words font-serif text-2xl font-semibold leading-tight text-ink">
                  <a href="{{ $s['websiteUrl'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="inline-flex max-w-full flex-wrap items-center gap-x-2 transition hover:text-lake" aria-label="{{ $partner->name }} — {{ $t('site officiel', 'official website') }}">
                    <span>{{ $partner->name }}</span>
                    <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/></svg>
                  </a>
                </h2>
              </div>
            </div>

            <p class="mt-5 text-[17px] leading-relaxed text-ink/80">{{ $s['desc'] }}</p>
            <dl class="mt-6 grid grid-cols-2 gap-4 border-y border-line py-4 sm:grid-cols-3">
              <div class="min-w-0">
                <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55"><span>{{ $t('Projets', 'Projects') }}</span></dt>
                <dd class="mt-1 text-lg font-semibold text-ink">{{ $s['projets'] ?? 0 }}</dd>
              </div>
              <div class="min-w-0">
                <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55"><span>{{$t('Période', 'Period')}}</span></dt>
                <dd class="mt-1 text-lg font-semibold text-ink">{{ $s['periode'] ?? '—' }}</dd>
              </div>
              <div class="col-span-2 sm:col-span-1">
                <div class="min-w-0">
                  <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55"><span>{{ $t('Budget cumulé','Combined budget') }}</span></dt>
                  <dd class="mt-1 text-lg font-semibold text-ink">{{ $s['budgetLabel'] ?? '—' }}</dd>
                </div>
              </div>
            </dl>
            <div class="mt-5 grow">
              <p class="text-xs font-semibold uppercase tracking-wider text-ink/55">{{ $t('Réalisations ensemble','Achievements together') }}</p>
              @if ($s['projetsTake']->isNotEmpty())
              <ul class="mt-2">
                @foreach ($s['projetsTake'] as $pr)
                <li>
                  <a href="{{ route('projets.show', [$locale, $pr->slug]) }}" class="group flex items-baseline gap-4 border-t border-line py-3 transition hover:text-lake">
                    <span class="w-12 shrink-0 font-serif font-semibold text-ochre">{{ $pr->year() ?? '—' }}</span>
                    <span class="min-w-0 grow text-[15px] leading-snug">{{ $pr->getTranslation('title', $locale) ?? ($pr->getTranslation('title', 'fr') ?: '—') }}</span>
                    <span class="shrink-0 text-lake transition group-hover:translate-x-1" aria-hidden="true">→</span>
                  </a>
                </li>
                @endforeach
              </ul>
              @endif
              @if ($s['projetsRestants'] > 0)
              <p class="border-t border-line pt-3 text-sm text-ink/60">{{ $t('et '.$s['projetsRestants'].' autres projets', 'and '.$s['projetsRestants'].' more projects') }}</p>
              @else
              <div class="border-t border-line"></div>
              @endif
            </div>
          </article>
        @empty
        @endforelse
        </div>

        <!-- Message affiché lorsqu'aucun résultat ne correspond -->
        <p id="em" class="mt-8 hidden border border-dashed border-line p-10 text-center text-ink/65"><span>{{ $t('Aucun partenaire ne correspond à votre recherche.','No partner matches your search.') }}</span> 
          <button type="button" class="font-semibold text-lake underline">{{ $t('Réinitialiser', 'Reset') }}</button>
        </p>

        <!-- Barre de pagination -->
        <nav id="pgn" aria-label="Pagination" class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6 print:hidden">
          <p id="rr" class="text-sm text-ink/60" aria-live="polite"></p>
          <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" id="pp" class="h-10 border border-line px-4 text-sm font-semibold text-ink transition hover:border-lake hover:text-lake disabled:pointer-events-none"><span>{{ $t('← Précédent','← Previous') }}</span></button>
            @for ($i = 1; $i <= $totalPages; $i++)
            <button type="button" class="pn h-10 w-10 border text-sm font-semibold transition" data-p="{{ $i }}" aria-label="Page {{ $i }}">{{ $i }}</button>
            @endfor
            <button type="button" id="pnx" class="h-10 border border-line px-4 text-sm font-semibold text-ink transition hover:border-lake hover:text-lake disabled:pointer-events-none"><span>{{ $t('Suivant →','Next →') }} </span></button>
          </div>
        </nav>
      </div>
    </section>
