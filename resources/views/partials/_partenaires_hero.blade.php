
<div class="border-b border-line bg-mist print:hidden">
    <nav aria-label="{{ $t('Fil d\'Ariane', 'Breadcrumb') }}" class="mx-auto max-w-7xl px-5 lg:px-8 flex flex-wrap items-center gap-2 py-3 text-sm text-ink/60">
        <a href="{{ route('accueil', ['locale' => $locale]) }}" class="transition hover:text-lake" data-en="Home">{{ $t('Accueil', 'Home') }}</a>
        <span aria-hidden="true">›</span>
        <span class="text-ink" data-en="Partners">{{ $t('Partenaires', 'Partners') }}</span>
    </nav>
</div>

<!-- Héro -->
<section id="top" class="bg-white">
    <div class="mx-auto max-w-7xl px-5 lg:px-8 pb-12 pt-10 lg:pt-14">
        <p class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-wider">
            <span class="text-lake">{{ $t('Partenariats', 'Partnerships') }}</span>
            <span class="text-ink/25" aria-hidden="true"></span>
            <!--span class="text-ink/70">{{ $compteurs['total'] }} <span data-en="partners">{{ $t('partenaires', 'partners') }}</span></!span-->
            <!--span class="text-ink/25" aria-hidden="true">|</!--span-->
            <!--span class="text-ink/70">{{ $periode }}</!span-->
        </p>
        <h1 class="mt-5 font-serif text-4xl font-semibold leading-tight text-ink md:text-5xl" data-en="Our partners">{{ $t('Nos partenaires', 'Our partners') }}</h1>
        <p class="mt-6 max-w-3xl border-l-4 border-ochre pl-5 text-lg leading-relaxed text-ink/70"
           data-en="OAAT carries out its projects with United Nations agencies, cooperation organisations and NGOs. Meet some of the partners who have delivered projects with us.">
            {{ $t("L'OAAT conduit ses projets avec des agences des Nations Unies, des organisations de coopération et des ONG. Découvrez quelques-uns des partenaires qui ont réalisé des projets avec nous.", 'OAAT carries out its projects with United Nations agencies, cooperation organisations and NGOs. Meet some of the partners who have delivered projects with us.') }}
        </p>
    </div>
</section>