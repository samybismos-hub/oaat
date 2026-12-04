<?php
$path = 'c:/laragon/www/oaat/resources/views/partials/_partenaires_profils.blade.php';
$content = file_get_contents($path);
$start = strpos($content, '<!-- Partenaire 1 : BETING -->');
$end = strpos($content, '        <!-- Message affiché');
$before = substr($content, 0, $start);
$after = substr($content, $end);
$loop = <<<'BLADE'
@forelse ($partenaires as $partner)
                @php
                    $s = $statsPart[$partner->id] ?? [];
                    $catLabel = $partner->category?->getLabelFor($locale) ?? '';
                    $catLabelEn = $partner->category?->getLabelFor('en') ?? '';
                    $catValue = $partner->category?->value ?? '';
                    $desc = strip_tags($partner->getTranslation('description', $locale) ?? '');
                    $descEn = strip_tags($partner->getTranslation('description', 'en') ?? $desc);
                    $logoUrl = $partner->getFirstMediaUrl('logo', 'thumb');
                    $maxProj = $maxProjectsListed;
                    $projetsList = $partner->projects?->take($maxProj) ?? collect();
                    $projetsRestants = $partner->projects ? max(0, $partner->projects->count() - $maxProj) : 0;
                    $slug = \Illuminate\Support\Str::slug($partner->name);
                @endphp
          <article id="r-{{ $slug }}" class="pc flex min-w-0 scroll-mt-32 flex-col border border-line bg-white p-6 transition duration-300 hover:border-lake hover:shadow-lg md:p-8" data-r data-cat="{{ $catValue }}" data-q="{{ \Illuminate\Support\Str::lower($partner->name) }} {{ \Illuminate\Support\Str::lower($catLabel) }} {{ \Illuminate\Support\Str::lower($catLabelEn) }} {{ \Illuminate\Support\Str::lower($desc) }} {{ \Illuminate\Support\Str::lower($descEn) }}">
            <div class="flex items-center gap-5">
              @if ($logoUrl)
              <img src="{{ $logoUrl }}" alt="" loading="lazy" class="h-16 w-16 shrink-0 object-contain">
              @else
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28207%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3E{{ substr(\Illuminate\Support\Str::upper($partner->name), 0, 4) }}%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-16 w-16 shrink-0 object-contain">
              @endif
              <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-lake" data-en="{{ $catLabelEn }}">{{ $catLabel }}</p>
                <h2 class="mt-1 break-words font-serif text-2xl font-semibold leading-tight text-ink"><span>{{ $partner->name }}</span></h2>
              </div>
            </div>
            <p class="mt-5 text-[17px] leading-relaxed text-ink/80" data-en="{{ $descEn }}">{{ $desc }}</p>
            <dl class="mt-6 grid grid-cols-2 gap-4 border-y border-line py-4 sm:grid-cols-3">
              <div class="min-w-0">
                <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55"><span data-en="Projects">Projets</span></dt>
                <dd class="mt-1 text-lg font-semibold text-ink">{{ $s['projets'] ?? 0 }}</dd>
              </div>
              <div class="min-w-0">
                <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55"><span data-en="Period">Période</span></dt>
                <dd class="mt-1 text-lg font-semibold text-ink">{{ $s['periode'] ?? '—' }}</dd>
              </div>
              <div class="col-span-2 sm:col-span-1">
                <div class="min-w-0">
                  <dt class="text-xs font-semibold uppercase tracking-wider text-ink/55"><span data-en="Combined budget">Budget cumulé</span></dt>
                  <dd class="mt-1 text-lg font-semibold text-ink"><span data-en="—">{{ $s['budgetLabel'] ?? '—' }}</span></dd>
                </div>
              </div>
            </dl>
            <div class="mt-5 grow">
              <p class="text-xs font-semibold uppercase tracking-wider text-ink/55" data-en="Achievements together">Réalisations ensemble</p>
              @if ($projetsList->isNotEmpty())
              <ul class="mt-2">
                @foreach ($projetsList as $pr)
                <li>
                  <a href="{{ route('projets.show', [$locale, $pr->slug]) }}" class="group flex items-baseline gap-4 border-t border-line py-3 transition hover:text-lake">
                    <span class="w-12 shrink-0 font-serif font-semibold text-ochre">{{ $pr->year() ?? '—' }}</span>
                    <span class="min-w-0 grow text-[15px] leading-snug" data-en="{{ $pr->getTranslation('title', 'en') ?? '' }}">{{ $pr->getTranslation('title', $locale) ?? ($pr->getTranslation('title', 'fr') ?: '—') }}</span>
                    <span class="shrink-0 text-lake transition group-hover:translate-x-1" aria-hidden="true">→</span>
                  </a>
                </li>
                @endforeach
              </ul>
              @endif
              @if ($projetsRestants > 0)
              <p class="border-t border-line pt-3 text-sm text-ink/60"><span data-en="and {{ $projetsRestants }} more projects">et {{ $projetsRestants }} autres projets</span></p>
              @else
              <div class="border-t border-line"></div>
              @endif
            </div>
          </article>
        @empty
        @endforelse
        </div>
BLADE;
$content = $before . $loop . $after;
file_put_contents($path, $content);
echo "Articles OK\n";