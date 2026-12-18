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
        $body = $this->getTranslation('body', $locale);

        // Repli français (PATTERNS §5) : un domaine saisi dans une seule langue
        // doit conserver sa section « Notre action » sur les deux versions du site.
        if (trim((string) $body) === '') {
            $body = $this->getTranslation('body', 'fr');
        }

        return (string) ($body ?? '');
    }

    /**
     * Titre SEO saisi dans Filament.
     *
     * Retourne une chaîne vide lorsque le champ est absent : la vue
     * domaines-show construit alors elle-même le titre de repli
     * (« {domaine} — Domaines d’intervention — OAAT »). Retomber ici sur le
     * seul nom du domaine priverait ce repli de tout effet (§11).
     */
    public function seoTitle(string $locale): string
    {
        $meta = $this->getTranslations('meta_title')[$locale] ?? null;

        return is_string($meta) && $meta !== '' ? $meta : '';
    }

    /**
     * Description SEO : celle saisie dans Filament, sinon l’accroche du domaine
     * (`summary` : intro, ou activités principales en repli §5).
     */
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
