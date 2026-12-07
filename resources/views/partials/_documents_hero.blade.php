{{--
    _documents_hero.blade.php — Héro de la page Documents (pages/documents-index).
    ─────────────────────────────────────────────────────────────────────────────
    Bloc clair (cf. maquette Documents.html l.180-204) : fil d'Ariane, ligne
    d'aperçu (Centre de documentation · N documents · formats présents), grand
    titre et chapeau à filet ochre.
    Aucun calcul ici (PATTERNS §2) : le titre et le chapeau reprennent la
    maquette, le décompte et les formats viennent du DocumentController.

    Variables :
        $compteurs     array{total:int, ...}
        $formatsLabel  (string) — extensions présentes, ex. « PDF, RTF, JPG »
        $locale        (string)
        $t             (helper)
--}}
@php
    $totalDocs = (int) ($compteurs['total'] ?? 0);
@endphp
<section id="top" class="bg-white">

    {{-- Fil d'Ariane --}}
    <div class="border-b border-line bg-mist print:hidden">
        <nav aria-label="{{ $t('Fil d\'Ariane', 'Breadcrumb') }}"
             class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-5 py-3 text-sm text-ink/60 lg:px-8">
            <a href="{{ route('accueil', ['locale' => $locale]) }}" class="transition hover:text-lake">{{ $t('Accueil', 'Home') }}</a>
            <span aria-hidden="true">›</span>
            <span class="text-ink">{{ $t('Documents', 'Documents') }}</span>
        </nav>
    </div>

    {{-- Titre de page & introduction --}}
    <div class="mx-auto max-w-7xl px-5 pb-10 pt-10 lg:px-8 lg:pt-14">

        {{-- Ligne d'aperçu : centre de documentation · N documents · formats --}}
        <p class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-wider">
            <span class="text-lake">{{ $t('Centre de documentation', 'Documentation centre') }}</span>
            <span class="text-ink/25" aria-hidden="true">|</span>
            <span class="text-ink/70">{{ $totalDocs }} {{ $totalDocs > 1 ? $t('documents', 'documents') : $t('document', 'document') }}</span>
            @if ($formatsLabel !== '')
                <span class="text-ink/25" aria-hidden="true">|</span>
                <span class="text-ink/70">{{ $formatsLabel }}</span>
            @endif
        </p>

        <h1 class="mt-5 max-w-4xl font-serif text-4xl font-semibold leading-tight text-ink md:text-5xl">
            {{ $t('Documents', 'Documents') }}
        </h1>

        <p class="mt-6 max-w-3xl border-l-4 border-ochre pl-5 text-lg leading-relaxed text-ink/70">
            {{ $t(
                "Présentation, pièces juridiques et administratives, rapport d'audit et textes de référence de l'OAAT, à consulter en ligne ou à télécharger.",
                'OAAT’s presentation, legal and administrative documents, audit report and reference texts, to read online or download.',
            ) }}
        </p>
    </div>
</section>
