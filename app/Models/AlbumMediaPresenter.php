<?php

namespace App\Models;

use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * AlbumMediaPresenter — transforme un Media Spatie en hash galerie.
 *
 * Contexte : la galerie (GalerieController, _galerie_media.blade.php)
 * attend pour chaque photo un tableau associatif structuré (un « hash $m »)
 * conforme au contrat DOM §3.1 de Implémentation_Album.md.
 *
 * Ce présentateur extrait la logique qui vivait dans GalerieController@buildMediaHash,
 * afin que le contrôleur ne soit qu'un orchestrateur, sans connaissance
 * du format interne de custom_properties (PATTERNS §2 — règle du métier).
 *
 * Appel :
 *     $hash = AlbumMediaPresenter::toHash($media, $album, $locale);
 */
class AlbumMediaPresenter
{
    /**
     * Construit le hash d'un média pour la vue galerie.
     *
     * @param  Media  $media  Instance Spatie Media (collection 'photos')
     * @param  Album  $album  Album parent (doit avoir ->project chargé)
     * @param  string  $locale  'fr' ou 'en' (pour fallback titres)
     * @return array Hash plat respectant le contrat §3.1
     */
    public static function toHash(Media $media, Album $album, string $locale): array
    {
        $props = $media->custom_properties ?? [];
        $project = $album->project;

        // ── Dimensions ────────────────────────────────────────────────────────
        $w = (int) ($props['w'] ?? 800);
        $h = (int) ($props['h'] ?? 600);
        $ori = $props['ori'] ?? ($w >= $h ? 'landscape' : 'portrait');

        // ── Titres bilingues (bruts ; la vue fait $t) ─────────────────────────
        $tf = (string) ($props['title_fr']
            ?? $album->getTranslation('title', 'fr')
            ?? $album->getTranslation('title', $locale)
            ?? '');
        $te = (string) ($props['title_en']
            ?? $album->getTranslation('title', 'en')
            ?? $tf);

        // ── Catégorie / thème / lieu (codes bruts) ────────────────────────────
        $cat = (string) ($props['cat'] ?? $project?->domain?->slug ?? '');
        $th = (string) ($props['th'] ?? $project?->domain?->slug ?? '');
        $lieu = (string) ($props['lieu'] ?? '');

        // D6 : ni custom_properties ni projet → repli « general ». Un `cat`
        // vide produirait un onglet et une chip sans libellé côté vue.
        if ($cat === '') {
            $cat = 'general';
        }

        // ── Libellés de catégorie (la vue les utilise via $t) ─────────────────
        $catLabel = (string) ($props['cat_label_fr']
            ?? $project?->domain?->getTranslation('name', 'fr')
            ?? '');
        if ($catLabel === '') {
            $catLabel = $cat === 'general' ? 'Général' : $cat;
        }

        $catLabelEn = (string) ($props['cat_label_en']
            ?? $project?->domain?->getTranslation('name', 'en')
            ?? '');
        if ($catLabelEn === '') {
            $catLabelEn = $cat === 'general' ? 'General' : $catLabel;
        }

        // ── Projet parent (noms bruts ; la vue fait $t) ───────────────────────
        $pfr = (string) ($props['project_fr']
            ?? $project?->getTranslation('title', 'fr')
            ?? $album->getTranslation('title', 'fr')
            ?? '');
        $pen = (string) ($props['project_en']
            ?? $project?->getTranslation('title', 'en')
            ?? $album->getTranslation('title', 'en')
            ?? $pfr);

        // ── Année ─────────────────────────────────────────────────────────────
        $y = (string) ($props['year'] ?? $project?->start_date?->format('Y') ?? '');

        // ── Référence stable OAAT-xxxx (lien direct, panier, nom de fichier) ──
        $id = (int) $media->id;
        $ref = 'OAAT-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);

        // ── URLs des images ───────────────────────────────────────────────────
        $card = $media->getUrl('card');
        $thumb = $media->getUrl('thumb');

        // D7 — §23.9 fait `#vd.download = data-dl` : c'est un NOM DE FICHIER,
        // jamais une URL. On le bâtit sur la référence stable (la table `media`
        // ne porte pas de colonne `extension` : on lit celle du fichier).
        $ext = pathinfo((string) $media->file_name, PATHINFO_EXTENSION);
        $dl = $ref.'.'.($ext !== '' ? $ext : 'jpg');

        // ── Source / crédit (bruts) ───────────────────────────────────────────
        $src = (string) ($props['src'] ?? '');
        $sfr = (string) ($props['source_fr'] ?? '');
        $sen = (string) ($props['source_en'] ?? $sfr);

        // ── Tableaux (par, col, use, tags) ────────────────────────────────────
        $par = (array) ($props['par'] ?? []);
        $col = (array) ($props['col'] ?? []);
        $use = (array) ($props['use'] ?? []);
        $tags = (array) ($props['tags'] ?? []);

        // D13 — toute photo appartient au moins à la collection de son album.
        // Sans ce repli, un simple téléversement depuis l'administration (qui ne
        // pose que w/h/ori) ne produisait aucun `data-col` : le bandeau #cs
        // restait vide et le filtre « collection » (.cc[data-col]) ne pouvait
        // jamais s'appliquer. Les collections saisies à la main restent
        // prioritaires (elles précèdent le slug de l'album).
        if (filled($album->slug)) {
            $col = array_values(array_unique(array_merge(
                array_filter($col, static fn ($c): bool => (string) $c !== ''),
                [(string) $album->slug],
            )));
        }

        // ── Chaîne de recherche normalisée (fulltext client-side) ─────────────
        // D8 — doit honorer le placeholder : image, référence, lieu, partenaire,
        // collection, usage, mots-clés. Même normalisation que `nz()` de §23 :
        // translittération des accents (Str::ascii) PUIS minuscules, la
        // ponctuation devenant un séparateur (et non une suppression).
        $tagWords = implode(' ', array_map(
            static fn ($tag): string => is_array($tag)
                ? trim(($tag['fr'] ?? '').' '.($tag['en'] ?? ''))
                : (string) $tag,
            $tags,
        ));

        $q = Str::of(implode(' ', array_filter([
            $tf,
            $te,
            $ref,
            $lieu,
            $pfr,
            $pen,
            implode(' ', $par),
            implode(' ', $col),
            implode(' ', $use),
            $tagWords,
        ])))
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9\s\-]/', ' ')
            ->squish()
            ->toString();

        // ── Retour du hash plat (§3.1) ────────────────────────────────────────
        return [
            'id' => $id,
            'ref' => $ref,
            'y' => $y,
            'w' => $w,
            'h' => $h,
            'ori' => $ori,
            'cat' => $cat,
            'th' => $th,
            'lieu' => $lieu,
            'tf' => $tf,
            'te' => $te,
            'pfr' => $pfr,
            'pen' => $pen,
            'src' => $src,
            'sfr' => $sfr,
            'sen' => $sen,
            'par' => $par,
            'col' => $col,
            'use' => $use,
            'tags' => $tags,
            'catLabel' => $catLabel,
            'catLabelEn' => $catLabelEn,
            'lieuLabel' => $lieu,
            'q' => $q,
            'card' => $card,
            'thumb' => $thumb,
            'dl' => $dl,
        ];
    }
}
