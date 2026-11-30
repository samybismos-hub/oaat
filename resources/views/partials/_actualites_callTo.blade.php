{{--
    _actualites_callTo.blade.php — Appel à l'action de la page Actualités.
    ──────────────────────────────────────────────────────────────────
    Reprend le style du CTA de _organisation.blade.php : fond bg-lake,
    titre bilingue, description, deux boutons (primaire ochre, secondaire
    outline blanc). Aucune newsletter — les liens pointent vers la page
    contact et le mail de la rédaction.

    Variables :
        $locale    string
        $settings  Setting::current() (optionnel, pour l'email de contact)
--}}
@php
    $mail = $settings?->get('email') ?: '';
@endphp

<section class="bg-lake text-white">
    <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-8 px-5 py-16 lg:flex-row lg:items-center lg:px-8">
        <div data-r>
            <h2 class="font-serif text-3xl font-semibold md:text-4xl">
                {{ $t("Une question, une demande d'information ?", "A question, a request for information?") }}
            </h2>
            <p class="mt-3 max-w-xl text-white/80">
                {{ $t(
                    "Notre équipe est à votre disposition pour toute demande d'information, d'interview ou de partenariat média.",
                    "Our team is available for any information, interview or media partnership request."
                ) }}
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('contact', ['locale' => $locale, 'objet' => 'i']) }}"
               class="relative overflow-hidden before:absolute before:inset-y-0 before:-left-full before:w-1/2 before:-skew-x-12 before:bg-white/40 before:transition-all before:duration-700 hover:before:left-[150%] bg-ochre px-7 py-3.5 font-semibold text-deep transition hover:-translate-y-0.5 hover:shadow-xl">
                {{ $t("Contacter la rédaction", "Contact the editorial team") }}
            </a>
            <a href="{{ route('contact', ['locale' => $locale, 'objet' => 'p']) }}"
               class="border border-white/40 px-7 py-3.5 font-semibold transition hover:bg-white hover:text-deep">
                {{ $t("Proposer un partenariat", "Propose a partnership") }}
            </a>
        </div>
    </div>
</section>
