        {{--
    _partenaires_stats.blade.php — Chiffres clés de la page Partenaires.
    ────────────────────────────────────────────────────────────────────
    Variables : $locale, $compteurs
        $compteurs['total']   int — nb total de partenaires
        $compteurs['projets'] int — nb de projets publiés avec partenaires
        $compteurs['types']   int — nb de rôles (Funder, Implementer)
    Contrat JS §5 : data-n = cible de l'animation compteur.
--}}
<section aria-label="Partenariats en chiffres">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <div data-r class="grid grid-cols-1 gap-px border border-line bg-line sm:grid-cols-3">
            <div class="bg-white px-5 py-7 md:px-8 md:py-9">
                <p class="font-serif text-4xl font-semibold text-ink md:text-5xl">
                    <span data-n="{{ $compteurs['total'] ?? 0 }}">{{ $compteurs['total'] ?? 0 }}</span>
                </p>
                <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-ink/60" data-en="Partners featured">{{ $t('Partenaires présentés', 'Partners featured') }}</p>
            </div>
            <div class="bg-white px-5 py-7 md:px-8 md:py-9">
                <p class="font-serif text-4xl font-semibold text-ink md:text-5xl">
                    <span data-n="{{ $compteurs['projets'] ?? 0 }}">{{ $compteurs['projets'] ?? 0 }}</span>
                </p>
                <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-ink/60" data-en="Projects carried out together">{{ $t('Projets réalisés ensemble', 'Projects carried out together') }}</p>
            </div>
            <div class="bg-white px-5 py-7 md:px-8 md:py-9">
                <p class="font-serif text-4xl font-semibold text-ink md:text-5xl">
                    <span data-n="{{ $compteurs['types'] ?? 0 }}">{{ $compteurs['types'] ?? 0 }}</span>
                </p>
                <p class="mt-1 text-xs font-semibold uppercase tracking-wider text-ink/60" data-en="Types of partner">{{ $t('Types de partenaires', 'Types of partner') }}</p>
            </div>
        </div>
    </div>
</section>