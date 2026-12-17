{{--
    _partenaires_contact.blade.php — Contact direct partenariats.
    ──────────────────────────────────────────────────────────────
    Variables : $locale, $t
--}}
<section id="contact" class="py-14 md:py-16">
    <div data-r class="mx-auto max-w-7xl px-5 lg:px-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
        <a href="{{ route('projets.index', ['locale' => $locale]) }}" class="font-semibold text-lake bg-[linear-gradient(currentColor,currentColor)] bg-[length:0%_2px] bg-[position:0_100%] bg-no-repeat pb-0.5 transition-[background-size] duration-300 hover:bg-[length:100%_2px]">
            <span>{{ $t('Voir les projets à financer','See the projects to fund') }}</span> →
        </a>
    </div>
</section>
