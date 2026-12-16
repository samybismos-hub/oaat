{{--
    _footer.blade.php — Pied de page complet.
    ────────────────────────────────────────────────────────────────
    Variables disponibles :
        $settings  (Setting|null) — email, phones, addresses, socials, logo
        $locale    (string)
        $t         (helper)
--}}
@php
    $navLinks = [
        [route('accueil', ['locale' => $locale]),      $t('Accueil',        'Home')],
        [route('organisation', ['locale' => $locale]), $t("L'Organisation", 'Organisation')],
        [route('domaines.index', ['locale' => $locale]),     $t("Domaines d'intervention", 'Areas of intervention')],
        [route('projets.index', ['locale' => $locale]),      $t('Projets',        'Projects')],
        [route('actualites.index', ['locale' => $locale]),   $t('Actualités',     'News')],
        [route('galerie.index', ['locale' => $locale]),      $t('Galerie',        'Gallery')],
        [route('contact', ['locale' => $locale]),      $t('Contact',        'Contact')],
    ];

    $socialIcons = [
        'facebook' => ['f',  'Facebook'],
        'linkedin' => ['in', 'LinkedIn'],
        'twitter'  => ['X',  'X'],
        'youtube'  => ['▶',  'YouTube'],
    ];

    $logoUrl  = $settings?->getFirstMediaUrl('logo') ?? '';
    $toastMsg = $t('Lien du réseau social à renseigner.', 'Social link to be added.');
    $socials  = $settings?->socials ?? [];
@endphp

<footer class="bg-deep text-sm text-white/70">

    <div class="mx-auto grid max-w-7xl gap-12 px-5 py-16 md:grid-cols-2 lg:grid-cols-12 lg:px-8">

        {{-- ═══ Colonne 1 : Logo + description + réseaux sociaux ── --}}
        <div class="lg:col-span-5">

            <a href="{{ route('accueil', ['locale' => $locale]) }}" class="flex items-center gap-3 text-white">
                @if (filled($logoUrl))
                    <img src="{{ $logoUrl }}" alt="OAAT"
                         class="h-12 w-12 rounded-lg object-contain">
                @else
                    @include('partials._logo_oaat', ['svgClass' => 'h-12 w-12'])
                @endif
                <span class="leading-tight">
                    <b class="block font-serif text-2xl">OAAT</b>
                    <span class="block text-xs text-white/60">
                        {{ $settings?->organisation_name
                            ?? $t("Organisation Africaine pour l'Aménagement des Territoires",
                                  'African Organisation for Land Planning') }}
                    </span>
                </span>
            </a>

            <p class="mt-5 max-w-md leading-relaxed">
                {{ $t("Aménagement des territoires et développement durable des communautés à l'Est de la RD Congo, depuis 1995.",
                      "Territorial planning and sustainable community development in eastern DR Congo, since 1995.") }}
            </p>

            {{-- Réseaux sociaux --}}
            <p class="mb-3 mt-7 font-semibold text-white">
                {{ $t('Réseaux sociaux', 'Follow us') }}
            </p>
            <div class="flex gap-2">
                @foreach ($socialIcons as $key => $icon)
                    @if (blank($socials[$key] ?? null))
                        <a href="#"
                           aria-label="{{ $icon[1] }}"
                           onclick="event.preventDefault();window.dispatchEvent(new CustomEvent('toast',{detail:'{{ $toastMsg }}'}))"
                           class="sc grid h-10 w-10 place-items-center border border-white/25 font-bold text-white transition hover:-translate-y-0.5 hover:border-ochre hover:bg-ochre hover:text-deep">
                            {{ $icon[0] }}
                        </a>
                    @else
                        <a href="{{ $socials[$key] }}" aria-label="{{ $icon[1] }}"
                           target="_blank" rel="noopener noreferrer"
                           class="sc grid h-10 w-10 place-items-center border border-white/25 font-bold text-white transition hover:-translate-y-0.5 hover:border-ochre hover:bg-ochre hover:text-deep">
                            {{ $icon[0] }}
                        </a>
                    @endif
                @endforeach
            </div>       {{-- fin réseaux sociaux --}}
        </div>           {{-- fin colonne 1 --}}

        {{-- ═══ Colonne 2 : Liens rapides ─────────────────────── --}}
        <div class="lg:col-span-3">
            <b class="text-white">{{ $t('Liens rapides', 'Quick links') }}</b>
            <ul id="fnav" class="mt-4 space-y-2.5">
                @foreach ($navLinks as $link)
                    <li>
                        <a href="{{ $link[0] }}" class="transition hover:text-ochre">
                            {{ $link[1] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- ═══ Colonne 3 : Coordonnées ───────────────────────── --}}
        <div id="coordonnees" class="scroll-mt-24 lg:col-span-4">
            <b class="text-white">{{ $t('Coordonnées', 'Contact details') }}</b>
            <ul class="mt-4 space-y-4 leading-relaxed">

                {{-- E-mail --}}
                <li>
                    <span class="block text-white">{{ $t('E-mail', 'Email') }}</span>
                    <a class="transition hover:text-ochre"
                       href="mailto:{{ $settings?->email ?? 'oaatrdc2000@gmail.com' }}">
                        {{ $settings?->email ?? 'oaatrdc2000@gmail.com' }}
                    </a>
                </li>

                {{-- Téléphone --}}
                <li>
                    <span class="block text-white">{{ $t('Téléphone', 'Phone') }}</span>
                    @php $phones = $settings?->phones ?? ['+243 993 537 325', '+243 896 127 195']; @endphp
                    @foreach ($phones as $phone)
                        <a class="transition hover:text-ochre"
                           href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">
                            {{ $phone }}
                        </a>@if (!$loop->last) · @endif
                    @endforeach
                </li>

                {{-- Adresses (translatables) --}}
                @php
                    $addresses = is_array($settings?->getTranslation('addresses', $locale))
                        ? $settings->getTranslation('addresses', $locale)
                        : [];
                @endphp
                @if (count($addresses) > 0)
                    @foreach ($addresses as $addr)
                        @php
                            $parts = explode(' : ', $addr, 2);
                            $label = $parts[0];
                            $value = $parts[1] ?? $addr;
                        @endphp
                        <li>
                            <span class="block text-white">{{ $label }}</span>
                            {{ $value }}
                        </li>
                    @endforeach
                @else
                    {{-- Fallback si aucune adresse en base --}}
                    <li>
                        <span class="block text-white">{{ $t('Bureau de représentation', 'Representation office') }}</span>
                        {{ $t("N° 007, Avenue Fizi II/Nyawera, Quartier Ndendere, Commune d'Ibanda, Bukavu, Sud-Kivu",
                              "No. 007, Fizi II/Nyawera Avenue, Ndendere Quarter, Ibanda Commune, Bukavu, South Kivu") }}
                    </li>
                    <li>
                        <span class="block text-white">{{ $t('Siège social', 'Head office') }}</span>
                        {{ $t('Nyangezi, Groupement de Karhongo, Territoire de Walungu',
                              'Nyangezi, Karhongo Grouping, Walungu Territory') }}
                    </li>
                @endif

            </ul>
        </div>

    </div>

    {{-- ═══ Barre copyright ───────────────────────────────────── --}}
    <div class="border-t border-white/10 py-5 text-center text-xs">
        &copy; {{ date('Y') }} OAAT. {{ $t('Tous droits réservés.', 'All rights reserved.') }}
    </div>

</footer>