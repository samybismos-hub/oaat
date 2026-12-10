<?php

namespace App\Models;

use App\Enums\ActualityCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\Attributes\Translatable;
use Spatie\Translatable\HasTranslations;

#[Fillable(['title', 'slug', 'summary', 'body', 'category', 'published_at', 'is_featured', 'photo_caption', 'photo_credit'])]
#[Translatable('title', 'summary', 'body', 'photo_caption', 'photo_credit')]
class Actuality extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'category' => ActualityCategory::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')
            ->singleFile()
            ->useDisk('public')
            ->storeConversionsOnDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(200)->height(150)->nonQueued();

        $this->addMediaConversion('card')
            ->width(600)->height(400)->nonQueued();

        $this->addMediaConversion('hero')
            ->width(1200)->height(630)->nonQueued();
    }

    /**
     * Résumé saisi par l'administrateur dans la langue demandée.
     *
     * Contrairement à l'ancien `excerpt()` qui découpait le corps de manière
     * automatique (peu professionnel), ce champ est rempli volontairement par
     * le rédacteur dans le formulaire Filament. Il sert sur la page d'accueil,
     * le flux d'actualités et les balises meta.
     *
     * Retourne une chaîne vide si aucun résumé n'a été saisi (fallback :
     * les vues peuvent afficher un extrait du body ou rien).
     */
    public function summary(string $locale = 'fr'): string
    {
        return trim($this->getTranslation('summary', $locale) ?? '');
    }

    /**
     * Légende de la photo de couverture, dans la langue demandée, avec repli sur
     * le français. Saisie par l'administrateur (jamais un texte de la maquette).
     */
    public function photoCaptionLabel(string $locale = 'fr'): string
    {
        $value = $this->getTranslation('photo_caption', $locale) ?? '';

        return trim(is_string($value) ? $value : '');
    }

    /**
     * Crédit de la photo de couverture (nom de l'auteur de l'image), dans la langue
     * demandée, avec repli sur le français. Le mot « Crédit » est ajouté par la vue.
     */
    public function photoCreditLabel(string $locale = 'fr'): string
    {
        $value = $this->getTranslation('photo_credit', $locale) ?? '';//?: $this->getTranslation('photo_credit', 'fr');

        return trim(is_string($value) ? $value : '');
    }


    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Chaîne normalisée pour la recherche plein texte (JS section 26).
     *
     * Retourne le titre + extrait, sans accents, en minuscules, sans HTML
     * et sans caractères spéciaux. Utilisé dans l'attribut HTML `data-q`
     * de chaque article <article> pour permettre la recherche par le
     * navigateur sans appel AJAX.
     */
    public function normalizedQuery(string $locale = 'fr'): string
    {
        $text = mb_strtolower(trim(strip_tags(
            ($this->getTranslation('title', $locale) ?? '') . ' ' .
            ($this->summary($locale) ?? '')
        )));

        $search  = ['é', 'è', 'ê', 'ë', 'à', 'â', 'ä', 'ù', 'û', 'ü', 'ô', 'ö', 'î', 'ï', 'ç', 'œ'];
        $replace = ['e', 'e', 'e', 'e', 'a', 'a', 'a', 'u', 'u', 'u', 'o', 'o', 'i', 'i', 'c', 'oe'];

        $text = str_replace($search, $replace, $text);

        return preg_replace('/[^a-z0-9\s]/', '', $text);
    }
}
