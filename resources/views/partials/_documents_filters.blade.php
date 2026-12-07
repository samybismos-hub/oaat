{{--
    _documents_filters.blade.php — Onglets de catégories (barre sticky) de la page Documents.
    ─────────────────────────────────────────────────────────────────────────────
    Barre collante #sn : onglets #tt (.tb[data-c]) + compteur .cnt par catégorie.
    Le reste des outils (recherche #q, thème #th, tri #so, vue .vb, compteur #rc,
    pagination #dpg) vit dans _documents_feed.blade.php (section #liste).
    Contrat DOM : JS §29 — ne pas modifier les IDs/classes sans mettre à jour le JS.

    Variables :
        $categories  array<int, array{value:string,label:string,labelEn:string,count:int}>
        $compteurs   array{total:int, years:int, annee_debut:?int, annee_fin:?int}
        $locale      string
        $t           helper
--}}
<div id="sn" class="sticky top-[73px] z-30 border-b border-line bg-white/95 backdrop-blur print:static">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <div id="tt" role="tablist" aria-label="{{ $t('Catégories de documents', 'Document categories') }}"
             class="flex flex-nowrap overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">

            {{-- Onglet « Tous » — actif par défaut (JS : S.type = '') --}}
            <button type="button" role="tab" data-c=""
                    class="tb shrink-0 whitespace-nowrap border-b-2 border-transparent py-3.5 pr-7 text-sm font-semibold text-ink/70 transition hover:text-lake border-lake text-lake"><span>{{ $t('Tous', 'All') }}</span> <span class="cnt font-normal text-ink/45">{{ $compteurs['total'] ?? 0 }}</span></button>

            @foreach ($categories as $cat)
                @php $vide = ($cat['count'] ?? 0) === 0; @endphp
                <button type="button" role="tab" data-c="{{ $cat['value'] }}"{{ $vide ? ' disabled' : '' }}
                        class="tb shrink-0 whitespace-nowrap border-b-2 border-transparent py-3.5 pr-7 text-sm font-semibold text-ink/70 transition hover:text-lake{{ $vide ? ' opacity-40 pointer-events-none' : '' }}"><span>{{ $cat['label'] }}</span> <span class="cnt font-normal text-ink/45">{{ $cat['count'] ?? 0 }}</span></button>
            @endforeach

        </div>
    </div>
</div>

