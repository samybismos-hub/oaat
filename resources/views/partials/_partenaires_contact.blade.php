{{--
    _partenaires_contact.blade.php — Contact direct partenariats.
    ──────────────────────────────────────────────────────────────
    Variables : $locale, $t
--}}
<section id="contact" class="py-14 md:py-16">
    <div data-r class="mx-auto max-w-7xl px-5 lg:px-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-lake" data-en="Partnership contact">{{ $t('Contact partenariats', 'Partnership contact') }}</p>
            <p class="mt-2 font-serif text-2xl font-semibold text-ink">Ir Roger Manema Cirhahingirwa</p>
            <p class="text-ink/65" data-en="OAAT national representative">{{ $t('Représentant national de l\'OAAT', 'OAAT national representative') }}</p>
            <p class="mt-3 text-[17px] text-ink">
                <a class="hover:text-lake" href="mailto:oaatrdc2000@gmail.com">oaatrdc2000@gmail.com</a> ·
                <a class="hover:text-lake" href="tel:+243993537325">+243 993 537 325</a> ·
                <a class="hover:text-lake" href="tel:+243896127195">+243 896 127 195</a>
            </p>
        </div>
        <a href="{{ route('projets.index', ['locale' => $locale]) }}" class="font-semibold text-lake bg-[linear-gradient(currentColor,currentColor)] bg-[length:0%_2px] bg-[position:0_100%] bg-no-repeat pb-0.5 transition-[background-size] duration-300 hover:bg-[length:100%_2px]">
            <span data-en="See the projects to fund">{{ $t('Voir les projets à financer', 'See the projects to fund') }}</span> →
        </a>
    </div>
</section>