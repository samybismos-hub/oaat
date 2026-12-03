        {{--
    _partenaires_stats.blade.php — Chiffres clés de la page Partenaires.
    ────────────────────────────────────────────────────────────────────
    Variables : $locale, $stats
        $compteurs['total']   int — nb total de partenaires
        $compteurs['projets'] int — nb de projets publiés avec partenaires
        $compteurs['types']   int — nb de rôles (Funder, Implementer)
    Contrat JS §5 : data-n = cible de l'animation compteur.
    
--}}
<section aria-label="Partenariats en chiffres">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <div data-r class="grid grid-cols-1 gap-px border border-line bg-line sm:grid-cols-3">
            @foreach ($stats as $stat)
                <div class="bg-white px-5 py-7 md:px-8 md:py-9">
                    <p class="font-serif text-4xl font-semibold text-ink md:text-5xl">
                        <span data-n="{{ $stat['valeur'] ?? 0 }}">{{ $stat['valeur'] ?? 0 }}</span>
                    </p>
                    <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-ink/60">{{ $t($stat['fr'], $stat['en']) }}</p>
                </div>
            @endforeach
            
        </div>
    </div>
</section>