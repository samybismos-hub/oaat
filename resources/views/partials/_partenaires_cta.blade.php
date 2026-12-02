{{--
    _partenaires_cta.blade.php — CTA « Devenir partenaire » en trois étapes.
    ──────────────────────────────────────────────────────────────────────────
    Variables : $locale, $t
--}}
<section id="devenir-partenaire" aria-labelledby="t-stp" class="scroll-mt-24 bg-deep py-16 text-white md:py-24">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-6" data-r>
            <div class="max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-wider text-ochre" data-en="Become a partner">{{ $t('Devenir partenaire', 'Become a partner') }}</p>
                <h2 class="mt-3 font-serif text-3xl font-semibold leading-tight text-white md:text-5xl" data-en="A partnership in three steps" id="t-stp">{{ $t('Un partenariat en trois étapes', 'A partnership in three steps') }}</h2>
            </div>
            <a class="bg-ochre px-7 py-4 text-center font-semibold text-deep transition hover:bg-white"
               href="mailto:oaatrdc2000@gmail.com?subject={{ $t('Devenir%20partenaire%20de%20l%E2%80%99OAAT', 'Become%20an%20OAAT%20partner') }}&amp;body={{ $t('Bonjour%2C%0A%0ANous%20souhaitons%20%C3%A9tudier%20un%20partenariat%20avec%20l%E2%80%99OAAT.%0A%0AMerci%20d%E2%80%99avance%2C', 'Hello%2C%0A%0AWe%20would%20like%20to%20explore%20a%20partnership%20with%20OAAT.%0A%0AThank%20you%2C') }}"
               data-href-fr="mailto:oaatrdc2000@gmail.com?subject=Devenir%20partenaire%20de%20l%E2%80%99OAAT&amp;body=Bonjour%2C%0A%0ANous%20souhaitons%20%C3%A9tudier%20un%20partenariat%20avec%20l%E2%80%99OAAT.%0A%0AMerci%20d%E2%80%99avance%2C"
               data-href-en="mailto:oaatrdc2000@gmail.com?subject=Become%20an%20OAAT%20partner&amp;body=Hello%2C%0A%0AWe%20would%20like%20to%20explore%20a%20partnership%20with%20OAAT.%0A%0AThank%20you%2C"
               data-en="Become a partner">{{ $t('Devenir partenaire', 'Become a partner') }}</a>
        </div>

        <!-- Étapes -->
        <ol class="mt-12 grid gap-10 md:grid-cols-3">
            <li class="border-t-2 border-ochre pt-6" data-r>
                <span class="font-serif text-5xl font-semibold text-ochre">01</span>
                <h3 class="mt-4 font-serif text-2xl font-semibold" data-en="Choose a project">{{ $t('Choisir un projet', 'Choose a project') }}</h3>
                <p class="mt-3 leading-relaxed text-white/75" data-en="Browse the available projects and identify the one that matches your priorities.">{{ $t('Parcourez les projets disponibles et identifiez celui qui correspond à vos priorités.', 'Browse the available projects and identify the one that matches your priorities.') }}</p>
            </li>
            <li class="border-t-2 border-ochre pt-6" data-r>
                <span class="font-serif text-5xl font-semibold text-ochre">02</span>
                <h3 class="mt-4 font-serif text-2xl font-semibold" data-en="Contact OAAT">{{ $t('Contacter l\'OAAT', 'Contact OAAT') }}</h3>
                <p class="mt-3 leading-relaxed text-white/75" data-en="Write to us: we send you the detailed sheet and answer your questions.">{{ $t('Écrivez-nous : nous vous transmettons la fiche détaillée et répondons à vos questions.', 'Write to us: we send you the detailed sheet and answer your questions.') }}</p>
            </li>
            <li class="border-t-2 border-ochre pt-6" data-r>
                <span class="font-serif text-5xl font-semibold text-ochre">03</span>
                <h3 class="mt-4 font-serif text-2xl font-semibold" data-en="Define the terms">{{ $t('Étudier les modalités', 'Define the terms') }}</h3>
                <p class="mt-3 leading-relaxed text-white/75" data-en="Together we define the funding and implementation terms.">{{ $t('Nous étudions ensemble les modalités de financement et de mise en œuvre.', 'Together we define the funding and implementation terms.') }}</p>
            </li>
        </ol>
    </div>
</section>