<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\Attributes\Translatable;
use Spatie\Translatable\HasTranslations;

#[Fillable(['slug', 'title', 'body', 'meta_title', 'meta_description', 'timeline', 'recognitions', 'zones', 'vision', 'mission', 'competences'])]
#[Translatable('title', 'body', 'meta_title', 'meta_description', 'timeline', 'recognitions', 'zones', 'vision', 'mission', 'competences')]
class Page extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia;

    /**
     * Les pages dites "système" : leur adresse est utilisée par la navigation
     * du site public. On interdit donc leur suppression et la modification
     * de leur slug depuis l'administration.
     *
     * Doit rester identique à App\Support\Pages\SystemPages::slugs() (source
     * unique du squelette) ; un test verrouille l'égalité (une constante PHP
     * ne peut pas appeler de méthode) :
     * SystemPageProvisionTest::test_les_slugs_systeme_sont_ceux_du_squelette.
     *
     * @var list<string>
     */
    public const SYSTEM_SLUGS = ['accueil', 'organisation', 'projets', 'domaines', 'partenaires', 'actualites', 'documents'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Indique si la page fait partie des pages système (accueil, organisation).
     */
    public function isSystem(): bool
    {
        return in_array($this->slug, self::SYSTEM_SLUGS, true);
    }

    /**
     * Verrou de sécurité au niveau du modèle : même un appel direct
     * `$page->delete()` est annulé pour les pages système.
     * En Eloquent, un écouteur `deleting` qui renvoie `false` bloque la suppression.
     */
    protected static function booted(): void
    {
        static::deleting(fn (Page $page): bool => ! $page->isSystem());
    }

    public function registerMediaCollections(): void
    {
        // Le disk « public » est indispensable : c'est lui qui est servi par
        // le symlink public/storage. Sans cette ligne, le composant Filament
        // utilise le disk par défaut de l'app (local → storage/app/private),
        // les fichiers ne sont pas exposés publiquement, et les images ne
        // s'affichent pas (on retombe sur les fallbacks fictifs).
        $this->addMediaCollection('hero')
            ->useDisk('public')
            ->storeConversionsOnDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('banner')
            ->width(1920)->height(800)->nonQueued();
    }

    /**
     * Titre à utiliser pour les moteurs de recherche :
     * le titre SEO s'il est renseigné, sinon le titre de la page.
     */
    public function seoTitle(string $locale): string
    {
        $metaTitle = $this->getTranslations('meta_title')[$locale] ?? null;

        if (is_string($metaTitle) && $metaTitle !== '') {
            return $metaTitle;
        }

        return $this->getTranslations('title')[$locale] ?? '';
    }

    /**
     * Description à utiliser pour les moteurs de recherche :
     * la description SEO si elle est renseignée, sinon un extrait du contenu
     * (avec le HTML retiré pour ne pas afficher de balises).
     */
    public function seoDescription(string $locale): string
    {
        $metaDescription = $this->getTranslations('meta_description')[$locale] ?? null;

        if (is_string($metaDescription) && $metaDescription !== '') {
            return $metaDescription;
        }

        // Le corps d'une page riche commence souvent par un titre (<h2>) : on
        // part du premier paragraphe, comme introText(), pour une description
        // lisible par les moteurs de recherche.
        return Str::limit($this->introText($locale), 155);
    }

    /**
     * Texte d'introduction de la page : son premier paragraphe, sans balises.
     *
     * Sert de texte institutionnel réutilisable — par exemple l'encadré
     * « À propos de l'OAAT » de la fiche actualité, alimenté par la page
     * Organisation. Repli sur le français (PATTERNS §5).
     */
    public function introText(string $locale): string
    {
        $body = (string) ($this->getTranslation('body', $locale) ?: $this->getTranslation('body', 'fr'));

        // Les pages riches contiennent plusieurs sections : on ne garde que le
        // premier paragraphe <p>…</p>. À défaut, tout le corps sans ses balises.
        if (preg_match('#<p\b[^>]*>(.*?)</p>#is', $body, $m) === 1) {
            $body = $m[1];
        }

        return trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function timelineFor(string $locale): array
    {
        $values = $this->getTranslation('timeline', $locale) ?? [];
        if ($values === [] || ! is_array($values)) {
            $values = $this->getTranslation('timeline', 'fr') ?? [];
        }

        return is_array($values) ? $values : [];
    }

    public function recognitionsFor(string $locale): array
    {
        $values = $this->getTranslation('recognitions', $locale) ?? [];
        if ($values === [] || ! is_array($values)) {
            $values = $this->getTranslation('recognitions', 'fr') ?? [];
        }

        return is_array($values) ? $values : [];
    }

    public function zonesFor(string $locale): array
    {
        $values = $this->getTranslation('zones', $locale) ?? [];
        if ($values === [] || ! is_array($values)) {
            $values = $this->getTranslation('zones', 'fr') ?? [];
        }

        return is_array($values) ? $values : [];
    }

    /**
     * Texte HTML traduit d'un champ éditorial de la page, avec repli sur le
     * français (PATTERNS §5). Une valeur absente renvoie une chaîne vide :
     * la vue n'affiche alors rien, jamais un texte codé en dur.
     */
    private function htmlFor(string $field, string $locale): string
    {
        $value = $this->getTranslation($field, $locale);

        if (! is_string($value) || trim($value) === '') {
            $value = $this->getTranslation($field, 'fr');
        }

        return is_string($value) ? $value : '';
    }

    /**
     * Présentation de la page : contenu de la colonne `body`, édité avec
     * l'éditeur riche (titres, paragraphes, listes).
     */
    public function bodyFor(string $locale): string
    {
        return $this->htmlFor('body', $locale);
    }

    /**
     * Carte « Vision » de la page Organisation.
     */
    public function visionFor(string $locale): string
    {
        return $this->htmlFor('vision', $locale);
    }

    /**
     * Carte « Mission » de la page Organisation.
     */
    public function missionFor(string $locale): string
    {
        return $this->htmlFor('mission', $locale);
    }

    /**
     * Les compétences transversales de la page "domaines" (page index des
     * domaines) : liste d'éléments {@titre, detail}, avec repli sur le français.
     *
     * @return list<array{titre?: string, detail?: string}>
     */
    public function competencesFor(string $locale): array
    {
        $values = $this->getTranslation('competences', $locale) ?? [];
        if ($values === [] || ! is_array($values)) {
            $values = $this->getTranslation('competences', 'fr') ?? [];
        }

        return array_values(array_filter(is_array($values) ? $values : [], fn ($item) => is_array($item)));
    }
}
