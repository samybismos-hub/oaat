{{--
    _documents_feed.blade.php — Outils de recherche, liste (#dl), état vide (#em),
    pagination (#dpg) de la page Documents.
    ─────────────────────────────────────────────────────────────────────────────
    Chaque <article class="doc" id="d{id}"> porte les data-* lus par le JS §29 :
        data-id (entier = suffixe de id="dN"), data-type (DocumentType),
        data-theme (DocumentTheme), data-sz (octets), data-title (tri A–Z),
        data-q (texte recherchable normalisé sans accent).
    Les valeurs d'affichage sont pré-calculées par DocumentController@index
    (typeLabel, themeLabel, titleSlug, searchableText, file_*, published_label) :
    la vue ne calcule rien (PATTERNS §2).

    Variables :
        $documents   Collection<Document> — publiés, triés par date desc
        $themes      array<int, array{value:string,label:string,labelEn:string,count:int}>
        $compteurs   array{total:int, ...}
        $perPage     int — taille de page (config oaat.documents.per_page)
        $totalPages  int — nombre de pages (calculé par le contrôleur)
        $locale      string
        $t           helper
--}}
<section id="liste" class="bg-white">
  <div class="mx-auto max-w-7xl px-5 py-10 lg:px-8 lg:py-12">

    {{-- ═══ Outils de recherche & tri ═══ --}}
    <div class="flex flex-wrap items-center gap-3">

      {{-- Recherche (#q) --}}
      <label class="relative block min-w-[14rem] grow md:max-w-md">
        <svg viewBox="0 0 24 24" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink/50" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>
        <input id="q" type="search" aria-label="{{ $t('Rechercher', 'Search') }}" placeholder="{{ $t('Rechercher un document…', 'Search a document…') }}" class="h-11 w-full border border-line pl-9 pr-3 text-sm outline-none transition focus:border-lake focus:ring-4 focus:ring-lake/15">
      </label>

      {{-- Thème (#th) --}}
      <select id="th" aria-label="{{ $t('Thème', 'Theme') }}" class="h-11 border border-line bg-white px-3 text-sm text-ink outline-none transition focus:border-lake focus:ring-4 focus:ring-lake/15">
        <option value="">{{ $t('Tous les thèmes', 'All themes') }}</option>
        @foreach ($themes as $th)
          <option value="{{ $th['value'] }}">{{ $th['label'] }}</option>
        @endforeach
      </select>

      {{-- Réinitialiser (#rs, révélé par le JS quand un filtre est actif) --}}
      <button type="button" id="rs" class="hidden h-11 px-2 text-sm font-semibold text-lake underline-offset-4 hover:underline">{{ $t('Réinitialiser', 'Reset') }}</button>

      {{-- Tri & vue --}}
      <div class="ml-auto flex items-center gap-3">
        <p id="rc" class="hidden text-sm text-ink/60 sm:block" aria-live="polite">{{ $compteurs['total'] ?? 0 }} {{ ($compteurs['total'] ?? 0) > 1 ? $t('documents', 'documents') : $t('document', 'document') }}</p>
        <select id="so" aria-label="{{ $t('Tri', 'Sort') }}" class="h-11 border border-line bg-white px-3 text-sm text-ink outline-none transition focus:border-lake focus:ring-4 focus:ring-lake/15">
          <option value="rec">{{ $t('Recommandé', 'Recommended') }}</option>
          <option value="az">{{ $t('Titre A–Z', 'Title A–Z') }}</option>
          <option value="type">{{ $t('Type de document', 'Document type') }}</option>
          <option value="big">{{ $t('Taille décroissante', 'Largest first') }}</option>
        </select>

        {{-- Sélecteur de vue grille / tableau (.vb) --}}
        <div class="hidden border border-line lg:flex">
          <button type="button" data-v="grid" class="vb grid h-11 w-11 place-items-center border-r border-line text-ink/60 transition last:border-r-0 hover:text-lake" aria-label="{{ $t('Grille', 'Grid') }}" title="{{ $t('Grille', 'Grid') }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/></svg>
          </button>
          <button type="button" data-v="table" class="vb grid h-11 w-11 place-items-center border-r border-line text-ink/60 transition last:border-r-0 hover:text-lake" aria-label="{{ $t('Tableau', 'Table') }}" title="{{ $t('Tableau', 'Table') }}">
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
        </div>
      </div>
    </div>

    {{-- ═══ Grille / Tableau des documents (#dl) ═══ --}}
    <div id="dl" data-view="grid" data-ps="{{ $perPage }}" class="group/g mt-8 grid scroll-mt-40 [grid-auto-flow:dense] gap-6 sm:grid-cols-2 lg:grid-cols-3">

      {{-- En-tête tableau (visible uniquement en mode table, via JS §29) --}}
      <div class="th hidden border-b-2 border-ink/80 pb-3 text-xs font-semibold uppercase tracking-wider text-ink/60 md:group-data-[view=table]/g:grid md:group-data-[view=table]/g:grid-cols-[minmax(0,1fr)_11rem_5rem_9rem_16rem] md:group-data-[view=table]/g:gap-6 md:group-data-[view=table]/g:px-5">
        <span>{{ $t('Titre', 'Title') }}</span><span>{{ $t('Type', 'Type') }}</span><span>{{ $t('Année', 'Year') }}</span><span>{{ $t('Format', 'Format') }}</span><span class="text-right">{{ $t('Actions', 'Actions') }}</span>
      </div>

      @forelse ($documents as $doc)
        @php
            $dTitle = $doc->getTranslation('title', $locale) ?: ($doc->getTranslation('title', 'fr') ?: '');
            $dHref  = $doc->file_url ?: '#';
            $dFmt   = $doc->file_format_label ?: 'PDF';
        @endphp
        <!--article id="d{{ $doc->id }}" class="doc group/d relative flex scroll-mt-40 flex-col border border-line bg-white transition duration-300 hover:border-lake/60 hover:shadow-lg md:group-data-[view=table]/g:grid md:group-data-[view=table]/g:grid-cols-[minmax(0,1fr)_11rem_5rem_9rem_16rem] md:group-data-[view=table]/g:items-center md:group-data-[view=table]/g:gap-6 md:group-data-[view=table]/g:px-5 md:group-data-[view=table]/g:py-4 md:group-data-[view=table]/g:border-x-0 md:group-data-[view=table]/g:border-t-0 md:group-data-[view=table]/g:shadow-none md:group-data-[view=table]/g:hover:shadow-none md:group-data-[view=table]/g:hover:bg-mist" data-id="{{ $doc->id }}" data-type="{{ $doc->typeValue }}" data-theme="{{ $doc->themeValue }}" data-sz="{{ $doc->file_size }}" data-title="{{ $doc->titleSlug }}" data-q="{{ $doc->searchableText }}"-->
        <article id="d{{ $doc->id }}" class="doc group/d relative flex scroll-mt-40 flex-col border border-line bg-white transition duration-300 hover:border-lake/60 hover:shadow-lg md:group-data-[view=table]/g:grid md:group-data-[view=table]/g:grid-cols-[minmax(0,1fr)_11rem_5rem_9rem_16rem] md:group-data-[view=table]/g:items-center md:group-data-[view=table]/g:gap-6 md:group-data-[view=table]/g:px-5 md:group-data-[view=table]/g:py-4 md:group-data-[view=table]/g:border-x-0 md:group-data-[view=table]/g:border-t-0 md:group-data-[view=table]/g:shadow-none md:group-data-[view=table]/g:hover:shadow-none md:group-data-[view=table]/g:hover:bg-mist" data-id="{{ $doc->id }}" data-type="{{ $doc->typeValue }}" data-theme="{{ $doc->themeValue }}" data-sz="{{ $doc->file_size }}" data-title="{{ $doc->titleSlug }}" data-q="{{ $doc->searchableText }}">

          {{-- Aperçu (placeholder SVG portant le format ; remplace le rendu PDF de la maquette) --}}
          <!--a href="{{ $dHref }}" tabindex="-1" aria-hidden="true" class="cv flex h-72 shrink-0 justify-center overflow-hidden bg-mist px-6 pt-6 sm:h-[23rem] sm:w-80 md:group-data-[view=table]/g:hidden">
            <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20300%20400%22%3E%3Crect%20width%3D%22300%22%20height%3D%22400%22%20fill%3D%22%23fff%22%2F%3E%3Crect%20width%3D%22300%22%20height%3D%22130%22%20fill%3D%22hsl(215%2C45%25%2C28%25)%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%2226%22%20width%3D%2226%22%20height%3D%2226%22%20fill%3D%22%23E3A82B%22%2F%3E%3Ctext%20x%3D%2262%22%20y%3D%2246%22%20font-family%3D%22sans-serif%22%20font-size%3D%2215%22%20font-weight%3D%22700%22%20fill%3D%22%23fff%22%3EOAAT%3C%2Ftext%3E%3Crect%20x%3D%2224%22%20y%3D%22176%22%20width%3D%22252%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22198%22%20width%3D%22220%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22220%22%20width%3D%22236%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22242%22%20width%3D%22180%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22352%22%20width%3D%2246%22%20height%3D%2224%22%20fill%3D%22%23EEF2F7%22%2F%3E%3Ctext%20x%3D%2247%22%20y%3D%22369%22%20text-anchor%3D%22middle%22%20font-family%3D%22sans-serif%22%20font-size%3D%2212%22%20font-weight%3D%22700%22%20fill%3D%22%2317508F%22%3E{{ $dFmt }}%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-full w-auto max-w-none border border-line object-cover object-top shadow-md transition duration-500 group-hover/d:-translate-y-1">
          </a-->
          <a href="documents/2%20DEPLIANT%20%20DE%20L%27ONG%20OAAT.rtf" tabindex="-1" aria-hidden="true" class="cv flex h-72 shrink-0 justify-center overflow-hidden bg-mist px-6 pt-6 md:group-data-[view=table]/g:hidden">
            <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20300%20400%22%3E%3Crect%20width%3D%22300%22%20height%3D%22400%22%20fill%3D%22%23fff%22%2F%3E%3Crect%20width%3D%22300%22%20height%3D%22130%22%20fill%3D%22hsl(215%2C45%25%2C28%25)%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%2226%22%20width%3D%2226%22%20height%3D%2226%22%20fill%3D%22%23E3A82B%22%2F%3E%3Ctext%20x%3D%2262%22%20y%3D%2246%22%20font-family%3D%22sans-serif%22%20font-size%3D%2215%22%20font-weight%3D%22700%22%20fill%3D%22%23fff%22%3EOAAT%3C%2Ftext%3E%3Crect%20x%3D%2224%22%20y%3D%22176%22%20width%3D%22252%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22198%22%20width%3D%22220%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22220%22%20width%3D%22236%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22242%22%20width%3D%22180%22%20height%3D%228%22%20fill%3D%22%23D6DEE8%22%2F%3E%3Crect%20x%3D%2224%22%20y%3D%22352%22%20width%3D%2246%22%20height%3D%2224%22%20fill%3D%22%23EEF2F7%22%2F%3E%3Ctext%20x%3D%2247%22%20y%3D%22369%22%20text-anchor%3D%22middle%22%20font-family%3D%22sans-serif%22%20font-size%3D%2212%22%20font-weight%3D%22700%22%20fill%3D%22%2317508F%22%3E{{ $dFmt }}%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-full w-auto max-w-none border border-line object-cover object-top shadow-md transition duration-500 group-hover/d:-translate-y-1">
          </a>

          {{-- Copier le lien (JS §18 / §29) --}}
          <button type="button" class="cp absolute right-3 top-3 z-10 grid h-9 w-9 place-items-center border border-line bg-white/95 text-ink/60 transition hover:text-lake focus:opacity-100 md:opacity-0 md:group-hover/d:opacity-100 md:group-data-[view=table]/g:hidden" data-id="{{ $doc->id }}" aria-label="{{ $t('Copier le lien', 'Copy link') }}" title="{{ $t('Copier le lien', 'Copy link') }}">
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 007.07 0l3-3a5 5 0 00-7.07-7.07l-1.5 1.5M14 11a5 5 0 00-7.07 0l-3 3a5 5 0 007.07 7.07l1.5-1.5"/></svg>
          </button>

          {{-- Infos document --}}
          <div class="flex grow flex-col p-6 sm:justify-center sm:p-8 md:group-data-[view=table]/g:contents">
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold uppercase tracking-wider md:group-data-[view=table]/g:contents">
              @if (!empty($doc->is_featured))
                <span class="bg-ochre px-2 py-0.5 text-[11px] font-bold text-deep md:group-data-[view=table]/g:hidden">{{ $t('À la une', 'Featured') }}</span>
              @endif
              <span class="text-lake md:group-data-[view=table]/g:order-2"><span>{{ $doc->typeLabel ?: '—' }}</span></span>
              @if ($doc->published_label)
                <span class="text-ink/50 md:group-data-[view=table]/g:order-3"><span>{{ $doc->published_label }}</span></span>
              @else
                <span class="hidden text-ink/50 md:group-data-[view=table]/g:order-3 md:group-data-[view=table]/g:inline">—</span>
              @endif
            </p>
            <div class="mt-3 md:group-data-[view=table]/g:order-1 md:group-data-[view=table]/g:mt-0">
              <h3 class="font-serif text-2xl font-semibold leading-snug text-ink md:group-data-[view=table]/g:text-base" data-ttl>{{ $dTitle }}</h3>
              {{-- description : colonne non encore créée (à la demande du client) — paragraphe ajouté ici ensuite --}}
            </div>
            <p class="mt-4 flex flex-wrap items-center gap-x-2 text-xs text-ink/60 md:group-data-[view=table]/g:mt-0 md:group-data-[view=table]/g:order-4">
              <span>{{ $dFmt }}</span>
              @if ($doc->file_size_label)
                <span aria-hidden="true">·</span>
                <span>{{ $doc->file_size_label }}</span>
              @endif
            </p>

            {{-- Actions --}}
            <div class="mt-auto sm:mt-0 flex flex-wrap items-center gap-x-5 gap-y-3 pt-5 md:group-data-[view=table]/g:flex-nowrap md:group-data-[view=table]/g:gap-x-3 md:group-data-[view=table]/g:order-5 md:group-data-[view=table]/g:mt-0 md:group-data-[view=table]/g:pt-0 md:group-data-[view=table]/g:justify-end">
              <a href="{{ $dHref }}" download type="{{ $doc->file_format ?: 'application/pdf' }}" class="inline-flex items-center gap-2 bg-lake px-5 py-3 text-sm font-semibold text-white transition hover:bg-deep md:group-data-[view=table]/g:border md:group-data-[view=table]/g:border-lake md:group-data-[view=table]/g:bg-white md:group-data-[view=table]/g:!text-lake md:group-data-[view=table]/g:px-3 md:group-data-[view=table]/g:py-2 md:group-data-[view=table]/g:hover:!text-white md:group-data-[view=table]/g:hover:!bg-lake">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>
                <span>{{ $t('Télécharger', 'Download') }}</span>
              </a>
              <a href="{{ $dHref }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-lake underline-offset-4 hover:underline">
                <span>{{ $t('Voir en ligne', 'See online') }}</span> <span class="sr-only">{{ $t('(nouvel onglet)', '(opens in a new tab)') }}</span>→
              </a>
            </div>
          </div>
        </article>
      @empty
      @endforelse

    </div>

    {{-- État vide (affiché par le JS quand aucun document ne correspond) --}}
    <div id="em" class="hidden border border-dashed border-line px-6 py-14 text-center">
      <p class="font-serif text-2xl text-ink">
        <span>{{ $t('Aucun document ne correspond à ces critères.', 'No document matches these criteria.') }}</span>
      </p>
      <button type="button" class="emc mt-5 bg-lake px-6 py-3 font-semibold text-white transition hover:bg-deep">{{ $t('Réinitialiser les filtres', 'Reset filters') }}</button>
    </div>

    {{-- Pagination (boutons générés dynamiquement — PATTERNS §19.3) --}}
    <nav id="dpg" aria-label="{{ $t('Pagination', 'Pagination') }}" class="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6 print:hidden{{ $totalPages > 1 ? '' : ' hidden' }}">
      <p id="dpr" class="text-sm text-ink/60" aria-live="polite"></p>
      <div class="flex flex-wrap items-center gap-1.5">
        <button type="button" id="dpp" class="h-10 border border-line px-4 text-sm font-semibold text-ink transition hover:border-lake hover:text-lake disabled:pointer-events-none">
          <span>{{ $t('← Précédent', '← Previous') }}</span>
        </button>
        @for ($i = 1; $i <= $totalPages; $i++)
          <button type="button" class="dpn h-10 w-10 border text-sm font-semibold transition" data-p="{{ $i }}" aria-label="{{ $t('Page', 'Page') }} {{ $i }}">{{ $i }}</button>
        @endfor
        <button type="button" id="dpx" class="h-10 border border-line px-4 text-sm font-semibold text-ink transition hover:border-lake hover:text-lake disabled:pointer-events-none">
          <span>{{ $t('Suivant →', 'Next →') }}</span>
        </button>
      </div>
    </nav>

  </div>
</section>