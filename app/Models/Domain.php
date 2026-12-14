<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\Attributes\Translatable;
use Spatie\Translatable\HasTranslations;

#[Fillable(['name', 'slug', 'objectives', 'activities', 'intro', 'interventions', 'formations', 'icon', 'position', 'body', 'meta_title', 'meta_description'])]
#[Translatable('name', 'objectives', 'activities', 'intro', 'interventions', 'formations', 'body', 'meta_title', 'meta_description')]
class Domain extends Model
{
    use HasFactory, HasTranslations;

    /**
     * Les attributs à convertir automatiquement en type PHP.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * Un domaine regroupe plusieurs projets (relation 1 vers N).
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }



    /** Corps « Notre action » (HTML RichEditor), repli FR (§5), jamais null. */
    public function bodyHtml(string $locale = 'fr'): string
    {
        return (string) ($this->getTranslation('body', $locale) ?: $this->getTranslation('body', 'fr'));
    }

    /** Titre SEO saisi dans Filament, sinon le nom du domaine (§11). */
    public function seoTitle(string $locale): string
    {
        $meta = $this->getTranslations('meta_title')[$locale] ?? null;

        return is_string($meta) && $meta !== '' ? $meta : (string) ($this->getTranslations('name')[$locale] ?? '');
    }

    /** Description SEO saisie dans Filament, sinon l'accroche (§11). */
    public function seoDescription(string $locale): string
    {
        $meta = $this->getTranslations('meta_description')[$locale] ?? null;

        return is_string($meta) && $meta !== '' ? trim($meta) : trim(strip_tags($this->summary($locale)));
    }



    /**
     * Résumé du domaine saisi par l'administrateur (colonne `intro`).
     *
     * Retourne la phrase d'accroche (`intro`) si renseignée, sinon
     * les activités principales (`activities`) en fallback.
     * Ne renvoie jamais null — toujours une chaîne (vide en dernier recours).
     */
    public function summary(string $locale = 'fr'): string
    {
        $intro = $this->getTranslation('intro', $locale) ?? '';

        if (trim($intro) !== '') {
            return $intro;
        }

        return trim($this->getTranslation('activities', $locale) ?? '');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }


}
