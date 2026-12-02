{{--
    _actualites_filters.blade.php — Barre de filtres (sticky) de la page actualités.
    ───────────────────────────────────────────────────────────────
    Barre collante sous le héro : onglets de catégories (#ct avec buttons[data-c]),
    champ recherche (#q), compteur de résultats (#rc).
    Contrat DOM : JS §26 (oaat.js lignes 369-382) — ne pas modifier les IDs ni
    les classes sans mettre à jour le JS.

    Variables :
        $categories   Collection (enum ActualityCategory::cases())
        $actualites   Collection (Eloquent) — pour le comptage initial
        $locale       string
        $t            helper fn
--}}
<div class="z-30 border-b border-line bg-white/95 backdrop-blur lg:sticky lg:top-[60px]">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 px-5 lg:px-8">

        {{-- Onglets catégories (#ct) --}}
        <div id="ct" role="tablist" class="flex max-w-full overflow-x-auto">
            <button data-c="all" role="tab"
                    class="shrink-0 whitespace-nowrap border-b-2 border-transparent px-3.5 py-2.5 text-sm font-medium text-ink/70 transition hover:text-lake border-ochre text-lake">
                {{ $t('Toutes', 'All') }}
            </button>
            @foreach ($categories as $cat)
                <button data-c="{{ $cat->value }}" role="tab"
                        class="shrink-0 whitespace-nowrap border-b-2 border-transparent px-3.5 py-2.5 text-sm font-medium text-ink/70 transition hover:text-lake">
                    {{ $cat->getLabelFor($locale) }}
                </button>
            @endforeach
        </div>

        {{-- Barre de droite : recherche + compteur --}}
        <div class="flex items-center gap-2 py-2.5">
            <label for="q" class="sr-only">{{ $t('Rechercher dans les actualités', 'Search news') }}</label>
            <input id="q" type="search"
                   placeholder="{{ $t('Rechercher…', 'Search…') }}"
                   class="w-48 border border-line bg-white px-3 py-2 text-sm text-ink/75 transition placeholder:text-ink/40 focus:border-lake lg:w-56">
            <span id="rc" class="px-2 py-1 text-xs tabular-nums text-ink/45">
                {{ $actualites->count() }} {{ $actualites->count() > 1 ? $t('articles', 'articles') : $t('article', 'article') }}
            </span>
        </div>

    </div>
</div>