
<section id="top" class="relative overflow-hidden border-b border-line bg-white">
    <!-- Fil d'Ariane -->
    <div class="border-b border-line bg-mist print:hidden">
      <nav aria-label="{{ $t("Fil d'Ariane", 'Breadcrumb') }}" class="mx-auto max-w-7xl px-5 lg:px-8 flex flex-wrap items-center gap-2 py-3 text-sm text-ink/60">
        <a href="{{ route('accueil', ['locale' => $locale]) }}" class="transition hover:text-lake">{{ $t('Accueil', 'Home') }}</a>
        <span aria-hidden="true">›</span>
        <span class="text-ink">{{ $t('Actualités', 'News') }}</span>
      </nav>
    </div>

    <!-- ==========================================================================
         SECTION : INTRODUCTION & TITRE
         ========================================================================== -->
    <section id="top" class="bg-white">
      <div class="mx-auto max-w-7xl px-5 lg:px-8 pb-10 pt-10 lg:pt-14">
        <p class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-wider">
          <span class="text-lake">{{ $t('Salle de presse', 'Newsroom') }}</span>
          <span class="text-ink/25" aria-hidden="true">|</span>
          <span class="text-ink/70">{{ $compteurs['articles'] }} <span>{{ $t('actualités', 'stories') }}</span></span>
          <span class="text-ink/25" aria-hidden="true">|</span>
          <span class="text-ink/70">{{ $compteurs['annee_debut'] }}–{{ $compteurs['annee_fin'] }}</span>
        </p>
        <h1 class="mt-5 font-serif text-4xl font-semibold leading-tight text-ink md:text-5xl">{{ $page?->getTranslation('title', $locale) ?? $t('Actualités', 'News') }}</h1>
        <p class="mt-6 max-w-3xl border-l-4 border-ochre pl-5 text-lg leading-relaxed text-ink/70" data-en="News of OAAT’s projects, partnerships and activities, for partners, donors and the media.">
          {{ strip_tags($page?->getTranslation('body', $locale) ?? $t("Nouvelles des projets, des partenariats et de la vie de l’OAAT, à l’attention des partenaires, des bailleurs et des médias.",
                "News of OAAT’s projects, partnerships and activities, for partners, donors and the media.")) }}
        </p>
      </div>
    </section>
</section>

