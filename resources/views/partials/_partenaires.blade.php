

{{--
    _partenaires.blade.php — Section Partenaires (marquee infini).
    ────────────────────────────────────────────────────────────────
    Variables disponibles :
        $partenaires  (Collection) — tous les partenaires triés par nom
        $locale       (string)
        $t            (helper)
--}}
@php
    $monogram = function (string $name): string {
        $hash = crc32($name);
        $hue  = abs($hash) % 360;
        if (str_contains($name, ' ')) {
            $parts = explode(' ', $name);
            $initials = '';
            foreach ($parts as $p) {
                if (!empty($p)) $initials .= mb_strtoupper(mb_substr($p, 0, 1));
            }
        } else {
            $initials = mb_substr($name, 0, 4);
        }
        return 'data:image/svg+xml;utf8,' . rawurlencode(
            "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'>"
            . "<rect width='64' height='64' fill='hsl({$hue},40%,32%)'/>"
            . "<text x='32' y='38' fill='#fff' font-family='sans-serif' font-size='17' font-weight='700' text-anchor='middle'>{$initials}</text>"
            . '</svg>'
        );
    };
    $img = fn($p) => $p->getFirstMediaUrl('logo', 'thumb') ?: $monogram($p->name);
    $fbk = fn($p) => filled($p->getFirstMediaUrl('logo', 'thumb')) ? $monogram($p->name) : $monogram($p->name);
    $mid = (int) ceil(count($partenaires ?? []) / 2);
    $row1 = $partenaires->slice(0, $mid)->values();
    $row2 = $partenaires->slice($mid)->values();
@endphp

<div class="mt-8 overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_6%,#000_94%,transparent)]">
        <div class="flex w-max animate-marq hover:[animation-play-state:paused] motion-reduce:animate-none">
          <div class="flex shrink-0 gap-8 pr-8">
            <!-- Partenaires - Liste répétée pour le défilement -->
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28207%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EBETI%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">BETING</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28114%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EPAM%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70" data-en="WFP">PAM</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%2817%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EPNUD%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70" data-en="UNDP">PNUD</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28349%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EAVSI%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">AVSI</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28309%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EBLD%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">BDOM / Louvain Développement</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28207%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3ECOMR%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">COMREC</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28214%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EUNIC%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">UNICEF</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%2898%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EUSAI%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">USAID</span>
            </div>
          </div>
          <!-- (Copie invisible pour continuité animation) -->
          <div class="flex shrink-0 gap-8 pr-8" aria-hidden="true">
            <!-- Partenaires - Liste répétée pour le défilement -->
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28207%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EBETI%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">BETING</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28114%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EPAM%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70" data-en="WFP">PAM</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%2817%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EPNUD%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70" data-en="UNDP">PNUD</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28349%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EAVSI%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">AVSI</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28309%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EBLD%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">BDOM / Louvain Développement</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28207%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3ECOMR%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">COMREC</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%28214%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EUNIC%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">UNICEF</span>
            </div>
            <div class="flex w-28 shrink-0 flex-col items-center gap-2 text-center">
              <img src="data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20fill%3D%22hsl%2898%2C40%25%2C32%25%29%22%2F%3E%3Ctext%20x%3D%2232%22%20y%3D%2238%22%20fill%3D%22%23fff%22%20font-family%3D%22sans-serif%22%20font-size%3D%2216%22%20font-weight%3D%22700%22%20text-anchor%3D%22middle%22%3EUSAI%3C%2Ftext%3E%3C%2Fsvg%3E" alt="" loading="lazy" class="h-12 w-12 object-contain">
              <span class="text-xs font-semibold text-ink/70">USAID</span>
            </div>
          </div>
        </div>
      </div>