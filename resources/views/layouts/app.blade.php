<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale ?? 'fr') }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    {{-- ─── SEO : chaque page peut surcharger ces valeurs ─── --}}
    <title>@yield('meta_title', "OAAT — Organisation Africaine pour l'Am\u00E9nagement des Territoires")</title>
    <meta name="description" content="@yield('meta_description', 'ONG interafricaine active \u00E0 l\u2019Est de la RD Congo depuis 1995 : sant\u00E9, eau, \u00E9ducation, s\u00E9curit\u00E9 alimentaire, infrastructures, protection et environnement.')">
    {{-- ─── SEO structurel : canonical + Open Graph ─────────────────── --}}
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="OAAT">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:locale" content="{{ ($locale ?? 'fr') === 'en' ? 'en_US' : 'fr_FR' }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('meta_title', 'OAAT — Organisation Africaine pour l\'Aménagement des Territoires')">
    <meta property="og:description" content="@yield('meta_description', 'ONG interafricaine active à l\'Est de la RD Congo depuis 1995 : santé, eau, éducation, sécurité alimentaire, infrastructures, protection et environnement.')">

    {{-- ─── Google Fonts : Public Sans + Source Serif 4 ─── --}}
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,500;8..60,600;8..60,700&display=swap" rel="stylesheet">

    {{-- ─── Tailwind CSS v4 (CDN) ─────────────────────────── --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <!--link rel="stylesheet" href="build/assets/app-Cd2UOiEs.css"-->

    {{-- ─── Configuration Tailwind : couleurs, polices, animations ─── --}}
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink:  '#12263F',
                        lake: '#17508F',
                        deep: '#0B2545',
                        ochre: '#E3A82B',
                        ochreDark: '#7A5200',
                        moss: '#2F7D52',
                        mist: '#F2F5F9',
                        line: '#D6DEE8',
                    },
                    fontFamily: {
                        sans:  ['Public Sans', 'system-ui', 'sans-serif'],
                        serif: ['Source Serif 4', 'Georgia', 'serif'],
                    },
                    keyframes: {
                        marq: {
                            from: { transform: 'translateX(0)' },
                            to:   { transform: 'translateX(-50%)' },
                        },
                        marqr: {
                            from: { transform: 'translateX(-50%)' },
                            to:   { transform: 'translateX(0)' },
                        },
                        bar: {
                            from: { width: '0%' },
                            to:   { width: '100%' },
                        },
                        dash: {
                            to: { strokeDashoffset: '0' },
                        },
                    },
                    animation: {
                        marq:  'marq 50s linear infinite',
                        marqr: 'marqr 55s linear infinite',
                        bar:   'bar 7s linear forwards',
                        dash:  'dash 5s ease-out forwards',
                    },
                },
            },
        };
    </script>

    {{-- ─── Permet aux pages filles d'injecter du contenu dans <head> ─── --}}
    @stack('head')
</head>
<body class="bg-white font-sans text-ink antialiased pt-[env(safe-area-inset-top,0px)] pb-[env(safe-area-inset-bottom,0px)] [&_*:focus-visible]:outline [&_*:focus-visible]:outline-2 [&_*:focus-visible]:outline-offset-2 [&_*:focus-visible]:outline-ochre">

    {{-- ─── Helper de traduction statique ─────────────────────── --}}
    @php
        $locale ??= 'fr';
        $t = fn($fr, $en) => $locale === 'en' ? $en : $fr;
    @endphp

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  Barre de progression (scroll)                            --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div id="pg" class="fixed left-0 top-0 z-[70] h-[3px] w-0 bg-ochre"></div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  Top bar (téléphone, email, sélecteur de langue)          --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @include('partials._topbar', ['settings' => $settings ?? null, 'locale' => $locale])

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  En-tête (logo + navigation)                               --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @include('partials._header', ['settings' => $settings ?? null,'locale' => $locale])

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  Contenu spécifique à chaque page                           --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <main class="transition-opacity duration-300">
        @yield('content')
    </main>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  Pied de page                                              --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @include('partials._footer', ['settings' => $settings ?? null, 'locale' => $locale])

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  Bouton retour en haut (progress ring)                     --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <button id="up"
            aria-label="{{ $t('Retour en haut', 'Back to top') }}"
            class="pointer-events-none fixed bottom-5 right-5 z-40 grid h-12 w-12 translate-y-4 place-items-center rounded-full bg-deep text-white opacity-0 shadow-xl transition duration-300 hover:bg-lake">
        <svg viewBox="0 0 48 48" class="absolute inset-0 -rotate-90" aria-hidden="true">
            <circle cx="24" cy="24" r="22" fill="none" stroke="#fff" stroke-opacity=".2" stroke-width="2"/>
            <circle id="rg" cx="24" cy="24" r="22" fill="none" stroke="#E3A82B" stroke-width="2"
                    pathLength="1" stroke-dasharray="1" stroke-dashoffset="1"/>
        </svg>
        <span class="relative">↑</span>
    </button>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  Toast de notification (affiché via JavaScript)            --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    <div id="ts"
         class="fixed bottom-4 left-4 z-50 translate-y-20 opacity-0 rounded-xl bg-ochre px-6 py-4 font-semibold text-deep shadow-2xl transition duration-500 motion-reduce:transition-none">
    </div>

    {{-- ═══════════════════════════════════════════════════════════ --}}
    {{--  Scripts JavaScript spécifiques à chaque page              --}}
    {{-- ═══════════════════════════════════════════════════════════ --}}
    @stack('scripts')
</body>
</html>
