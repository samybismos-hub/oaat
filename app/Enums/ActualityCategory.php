<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * La catégorie thématique d'une actualité (colonne "category", de type chaîne).
 *
 * Comme DocumentType, cet enum évite d'écrire à la main les libellés
 * (« communique » → « Communiqué ») et sert à filtrer les actualités
 * sur le site public par famille de contenu.
 *
 * L'administrateur choisit la catégorie dans un Select au moment de la
 * création ou de l'édition d'une actualité.
 */
enum ActualityCategory: string implements HasColor, HasLabel
{
    case Communique = 'communique';
    case Evenement = 'evenement';
    case Projet = 'projet';
    case Rapport = 'rapport';
    case Publication = 'publication';
    case Document = 'document';
    case Divers = 'divers';

    /**
     * Libellé en français pour l'administration Filament (contrat HasLabel).
     * Ne pas supprimer — utilisé par les Select et les badges Filament.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Communique => 'Communiqué',
            self::Evenement => 'Événement',
            self::Projet => 'Projet',
            self::Rapport => 'Rapport',
            self::Publication => 'Publication',
            self::Document => 'Document officiel',
            self::Divers => 'Divers',
        };
    }

    /**
     * Libellé localisé pour le site public.
     *
     * Utilisé dans les vues _actualites_filters et _actualites_feed pour
     * afficher le nom de la catégorie dans la langue de navigation.
     * @param string $locale 'fr' ou 'en'.
     */
    public function getLabelFor(string $locale = 'fr'): string
    {
        return match ($this) {
            self::Communique => $locale === 'en' ? 'Press release' : 'Communiqué',
            self::Evenement  => $locale === 'en' ? 'Event' : 'Événement',
            self::Projet     => $locale === 'en' ? 'Project' : 'Projet',
            self::Rapport    => $locale === 'en' ? 'Report' : 'Rapport',
            self::Publication => $locale === 'en' ? 'Publication' : 'Publication',
            self::Document   => $locale === 'en' ? 'Official document' : 'Document officiel',
            self::Divers     => $locale === 'en' ? 'Miscellaneous' : 'Divers',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Communique => 'info',
            self::Evenement => 'warning',
            self::Projet => 'primary',
            self::Rapport => 'gray',
            self::Publication => 'success',
            self::Document => 'danger',
            self::Divers => 'gray',
        };
    }
}