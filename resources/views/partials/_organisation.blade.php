{{-- _organisation.blade.php (le hero est rendu par pages/organisation.blade.php via _hero_simple) --}}
{{--
    Aucun texte éditorial n'est écrit dans ce partial, sauf les textes
    d'interface (libellés des cartes Vision/Mission, titres et sous-titres des
    sections). Tout le reste vient de la base :
      - présentation ....... colonne `body` (éditeur riche), rendue avec des
                             variantes Tailwind [&>h2]:… [&>p]:… [&>ul]:… qui
                             reproduisent la maquette sans balisage dans le Blade ;
      - cartes Vision/Mission : colonnes traduisibles de la page Organisation ;
      - fondateur ......... TeamMember marqué is_founder ;
      - carte d'identité ... config/oaat.php (date de création), zones de la page
                             (provinces) et paramètres du site (adresses).
    Une valeur absente n'affiche rien : la section et son entrée de sous-nav
    disparaissent ensemble. Aucun texte de repli n'est codé ici.
--}}
@php
    $locale ??= 'fr';
    $t ??= fn ($fr, $en) => $locale === 'en' ? $en : $fr;

    $presentation ??= '';
    $vision       ??= '';
    $mission      ??= '';
    $foundedLabel ??= '';
    $settings     ??= null;
    $founder      ??= null;
    $timeline     ??= [];
    $recognitions ??= [];
    $zones        ??= [];

    // Cartes « Vision » / « Mission » : les libellés sont des éléments
    // d'interface, le contenu vient du CMS. Une carte vide n'est pas rendue.
    $pillars = array_values(array_filter([
        ['label' => $t('Vision', 'Vision'), 'html' => $vision, 'accent' => 'border-t-lake'],
        ['label' => $t('Mission', 'Mission'), 'html' => $mission, 'accent' => 'border-t-ochre'],
    ], fn (array $pillar): bool => filled($pillar['html'])));

    // Provinces présentes dans les zones : la clé est une donnée technique
    // stable (« Sud-Kivu », « Nord-Kivu »), le libellé est traduit à l'affichage.
    $provinceLabels = [];
    foreach (array_keys($zones) as $province) {
        $provinceLabels[$province] = match ($province) {
            'Sud-Kivu'  => $t('Sud-Kivu', 'South Kivu'),
            'Nord-Kivu' => $t('Nord-Kivu', 'North Kivu'),
            default     => $province,
        };
    }

    // Carte d'identité : uniquement des données déjà en base ou en config.
    $identity = [];
    if (filled($foundedLabel)) {
        $identity[] = [$t('Création', 'Founded'), $foundedLabel];
    }
    if ($provinceLabels !== []) {
        $identity[] = [$t("Zone d'action", 'Area of action'), implode(', ', $provinceLabels)];
    }
    $addresses = $settings ? (array) ($settings->getTranslation('addresses', $locale) ?: []) : [];
    foreach ($addresses as $address) {
        if (! is_string($address) || trim($address) === '') {
            continue;
        }
        // Format enregistré dans les paramètres du site : « Libellé : valeur ».
        [$label, $value] = array_pad(explode(' : ', $address, 2), 2, null);
        $identity[] = [$label, $value ?? $label];
    }

    // Sections réellement affichables (le sous-nav suit exactement les mêmes
    // conditions : pas d'ancre orpheline quand une colonne est vidée).
    $has = [
        'presentation'   => filled($presentation),
        'mission'        => $pillars !== [],
        'histoire'       => $timeline !== [],
        'fondateur'      => $founder !== null,
        'reconnaissance' => $recognitions !== [],
        'zones'          => $zones !== [],
    ];

    $navItems = array_values(array_filter([
        ['presentation', $t('Présentation', 'Overview')],
        ['mission', $t('Mission et vision', 'Mission and vision')],
        ['histoire', $t('Histoire', 'History')],
        ['fondateur', $t('Fondateur', 'Founder')],
        ['reconnaissance', $t('Reconnaissance', 'Recognition')],
        ['zones', $t('Zones', 'Areas')],
    ], fn (array $item): bool => $has[$item[0]]));
@endphp
{{-- SOUS-NAV --}}
@if ($navItems !== [])
<div class="sticky top-[60px] z-30 border-b border-line bg-white/95 backdrop-blur">
    <nav id="sn" class="mx-auto flex max-w-7xl overflow-x-auto px-5 lg:px-8" aria-label="{{ $t('Sections','Sections') }}">
        @foreach ($navItems as [$anchor, $label])
            <a href="#{{ $anchor }}" class="snl whitespace-nowrap border-b-2 px-4 py-3.5 text-sm font-medium transition {{ $loop->first ? 'border-ochre text-lake' : 'border-transparent text-ink/70 hover:text-lake' }}">{{ $label }}</a>
        @endforeach
    </nav>
</div>
@endif
{{-- PRESENTATION (contenu riche de la colonne `body`, stylé par variantes) --}}
@if ($has['presentation'])
<section id="presentation" class="mx-auto max-w-7xl scroll-mt-32 px-5 py-24 lg:px-8">
    <div class="grid gap-14 lg:grid-cols-5">
        <div @class([
            'lg:col-span-3' => $identity !== [],
            'lg:col-span-5' => $identity === [],
            '[&>h2]:font-serif [&>h2]:text-4xl [&>h2]:font-semibold [&>h2]:leading-tight [&>h2]:text-lake [&>h2]:md:text-5xl',
            '[&>p]:mt-6 [&>p]:text-lg [&>p]:leading-relaxed [&>p]:text-ink/75 [&>p+p]:mt-4 [&>p+p]:text-base',
            '[&>ul]:mt-8 [&>ul]:grid [&>ul]:list-none [&>ul]:gap-4 [&>ul]:sm:grid-cols-2',
            '[&>ul>li]:border-l-4 [&>ul>li]:border-ochre [&>ul>li]:bg-mist [&>ul>li]:p-5 [&>ul>li]:text-sm [&>ul>li]:leading-relaxed',
        ]) data-r>
            {!! $presentation !!}
        </div>
        @if ($identity !== [])
            <dl data-r class="h-fit border border-line border-t-4 border-t-lake bg-white p-6 shadow-xl lg:col-span-2">
                @foreach ($identity as [$label, $value])
                    <div class="flex gap-4 border-b border-line py-4 last:border-0">
                        <dt class="w-32 shrink-0 text-sm text-ink/60">{{ $label }}</dt>
                        <dd class="font-semibold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
@endif
{{-- VISION & MISSION (colonnes traduisibles `vision` et `mission`) --}}
@if ($has['mission'])
<section id="mission" class="scroll-mt-32 bg-mist py-24">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($pillars as $pillar)
                <article data-r class="border border-line border-t-4 {{ $pillar['accent'] }} bg-white p-8 lg:p-10">
                    <h2 class="font-serif text-3xl font-semibold text-lake">{{ $pillar['label'] }}</h2>
                    <div class="mt-4 [&>p]:leading-relaxed [&>p]:text-ink/75 [&>p+p]:mt-4 [&>ul]:mt-4 [&>ul]:list-disc [&>ul]:pl-5 [&>ul>li]:leading-relaxed [&>ul>li]:text-ink/75">
                        {!! $pillar['html'] !!}
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
{{-- TIMELINE (colonne traduisible `timeline`) --}}
@if ($has['histoire'])
<section id="histoire" class="mx-auto max-w-7xl scroll-mt-32 px-5 py-24 lg:px-8">
    <div class="relative">
        <div id="tl" class="absolute bottom-0 left-[19px] top-0 w-[3px] bg-line md:left-1/2 md:-ml-[1.5px]" aria-hidden="true">
            <div id="tlp" class="h-0 w-full bg-ochre transition-[height] duration-200 ease-out"></div>
        </div>
        <ol class="relative">
        @foreach ($timeline as $entry)
            @php [$year, $title, $desc] = $entry; @endphp
            <li data-r class="relative pb-12 pl-10 last:pb-0 md:grid md:grid-cols-2 md:gap-16 md:pl-0">
                <i class="absolute left-0 top-2 z-10 h-4 w-4 rounded-full border-2 border-ochre bg-white md:left-1/2 md:-ml-2"></i>
                <p class="font-serif text-4xl font-semibold text-lake md:text-right">{{ $year }}</p>
                <div>
                    <h3 class="font-serif text-xl font-semibold">{{ $title }}</h3>
                    <p class="mt-2 leading-relaxed text-ink/70">{{ $desc }}</p>
                </div>
            </li>
        @endforeach
        </ol>
    </div>
</section>
@endif
{{-- FONDATEUR (TeamMember marqué is_founder — aucun texte de repli) --}}
@if ($has['fondateur'])
<section id="fondateur" class="scroll-mt-32 bg-mist py-24">
    <div class="mx-auto grid max-w-7xl items-center gap-14 px-5 lg:grid-cols-2 lg:px-8">
        <div data-r class="overflow-hidden shadow-xl">
            @if ($founder->getFirstMediaUrl('photo', 'card'))
                <img src="{{ $founder->getFirstMediaUrl('photo', 'card') }}" alt="{{ $founder->name }}" class="aspect-[4/5] w-full object-cover">
            @else
                <img data-w data-ph="{{ $founder->name }}|205" alt="{{ $founder->name }}" class="aspect-[4/5] w-full object-cover">
            @endif
        </div>
        <div data-r>
            <h2 class="font-serif text-4xl font-semibold text-lake md:text-5xl">{{ $t('Le fondateur','The founder') }}</h2>
            @if (filled($founder->name))
                <p class="mt-6 font-serif text-2xl text-ink">{{ $founder->name }}</p>
            @endif
            @if ($role = $founder->getTranslation('role', $locale))
                <p class="mt-1 font-semibold text-moss">{{ $role }}</p>
            @endif
            @if ($bio = $founder->getTranslation('bio', $locale))
                <p class="mt-5 leading-relaxed text-ink/75">{{ $bio }}</p>
            @endif
            @if ($quote = $founder->getTranslation('quote', $locale))
                <blockquote class="mt-8 border-l-4 border-ochre bg-white p-6 font-serif text-xl leading-snug">&laquo; {{ $quote }} &raquo;</blockquote>
            @endif
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="relative overflow-hidden before:absolute before:inset-y-0 before:-left-full before:w-1/2 before:-skew-x-12 before:bg-white/40 before:transition-all before:duration-700 hover:before:left-[150%] mt-8 inline-block bg-lake px-7 py-3.5 font-semibold text-white transition hover:bg-deep hover:shadow-lg">{{ $t('Contacter le fondateur','Contact the founder') }}</a>
        </div>
    </div>
</section>
@endif
{{-- RECONNAISSANCE (colonne traduisible `recognitions`) --}}
@if ($has['reconnaissance'])
<section id="reconnaissance" class="mx-auto max-w-7xl scroll-mt-32 px-5 py-24 lg:px-8">
    <div data-r>
        <h2 class="font-serif text-4xl font-semibold text-lake md:text-5xl">{{ $t("Reconnaissance officielle","Official recognition") }}</h2>
        <p class="mt-4 max-w-2xl text-ink/70">{{ $t("Une organisation enregistrée et reconnue par les autorités judiciaires, administratives et de planification.","An organisation registered and recognised by the judicial, administrative and planning authorities.") }}</p>
    </div>
    <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($recognitions as $rec)
            @php [$title, $authority, $desc] = $rec; @endphp
            <div data-r class="sp group relative overflow-hidden border border-line bg-white p-6 transition duration-300 before:pointer-events-none before:absolute before:inset-0 before:opacity-0 before:transition before:duration-300 before:bg-[radial-gradient(240px_circle_at_var(--x,50%)_var(--y,50%),rgba(23,80,143,.09),transparent_70%)] hover:-translate-y-1 hover:border-lake hover:shadow-xl hover:before:opacity-100">
                <span class="relative grid h-11 w-11 place-items-center bg-moss/10 text-moss"><svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4"/></svg></span>
                <h3 class="relative mt-4 font-serif text-lg font-semibold text-lake">{{ $title }}</h3>
                <p class="relative mt-2 break-words font-mono text-xs text-ink/70">{{ $desc }}</p>
                <p class="relative mt-3 text-sm text-ink/65">{{ $authority }}</p>
            </div>
        @endforeach
    </div>
</section>
@endif
{{-- ZONES (colonne traduisible `zones`) --}}
@if ($has['zones'])
@php
    // Sous-titre calculé : ni nombre ni province n'est figé dans la vue (§5).
    $zoneCount = array_sum(array_map('count', $zones));
    $provinceCount = count($zones);
@endphp
<section id="zones" class="scroll-mt-32 bg-deep py-24 text-white">
    <div class="mx-auto grid max-w-7xl gap-12 px-5 lg:grid-cols-5 lg:px-8">
        <div class="lg:col-span-2" data-r>
                <h2 class="font-serif text-4xl font-semibold leading-tight">{{ $t("Là où nous intervenons","Where we work") }}</h2>
                <p class="mt-4 text-white/70">{{ $zoneCount }} {{ $t("zones d'intervention", 'areas of intervention') }} · {{ $provinceCount }} {{ $t('provinces couvertes', 'provinces covered') }}</p>
            <div id="zt" class="mt-8 flex gap-2" role="tablist" aria-label="{{ $t('Provinces','Provinces') }}">
                @foreach ($zones as $province => $entries)
                    <button type="button" data-zt="{{ $province }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" class="rounded-full px-5 py-2.5 text-sm font-semibold transition {{ $loop->first ? 'bg-ochre text-deep' : 'border border-white/30 hover:bg-white/10' }}">{{ $provinceLabels[$province] ?? $province }}</button>
                @endforeach
            </div>
        </div>
           @php $firstProvince = array_key_first($zones); @endphp
        <div id="zp" class="grid gap-3 transition duration-300 sm:grid-cols-2 lg:col-span-3">
            @foreach ($zones as $province => $entries)
            @foreach ($entries as $zone)
                <div data-zp="{{ $province }}" class="border border-white/15 bg-white/5 p-5 transition duration-300 hover:border-ochre hover:bg-white/10{{ $province === $firstProvince ? '' : ' hidden' }}">
                    <b class="font-serif text-lg">{{ $zone[0] }}</b>
                    <p class="mt-1 text-sm text-white/65">{{ $zone[1] }}</p>
                </div>
            @endforeach
            @endforeach
        </div>
    </div>
</section>
@endif
{{-- CTA --}}
<section class="bg-lake text-white">
    <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-8 px-5 py-16 lg:flex-row lg:items-center lg:px-8">
        <div data-r>
            <h2 class="font-serif text-3xl font-semibold md:text-4xl">{{ $t("Un projet, un partenariat ?","A project, a partnership?") }}</h2>
            <p class="mt-3 max-w-xl text-white/80">{{ $t("Parlons de la facon dont l'OAAT peut agir avec vous.","Let's discuss how OAAT can act with you.") }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="relative overflow-hidden before:absolute before:inset-y-0 before:-left-full before:w-1/2 before:-skew-x-12 before:bg-white/40 before:transition-all before:duration-700 hover:before:left-[150%] bg-ochre px-7 py-3.5 font-semibold text-deep transition hover:-translate-y-0.5 hover:shadow-xl">{{ $t("Nous contacter","Contact us") }}</a>
            <a href="{{ route('projets.index', ['locale' => $locale]) }}" class="border border-white/40 px-7 py-3.5 font-semibold transition hover:bg-white hover:text-deep">{{ $t("Voir les projets","View projects") }}</a>
        </div>
    </div>
</section>
