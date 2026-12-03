<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * La catégorie institutionnelle d'un partenaire (colonne "category" de la
 * table `partners`).
 *
 * Correspond aux onglets de filtrage de la section « Partenaires » sur le
 * site public (data-c). Les libellés bilingues vivent dans getLabelFor().
 *
 * Contrat triple : HasLabel (Filament admin FR), HasColor (badge), getLabelFor.
 */
enum PartnerCategory: string implements HasColor, HasLabel
{
    case UnitedNations = 'un';
    case Cooperation = 'coop';
    case Funds = 'fonds';
    case Organization = 'org';
    case Public = 'pub';

    /**
     * Libellé en français pour l'administration Filament (contrat HasLabel).
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::UnitedNations => 'Nations Unies',
            self::Cooperation   => 'Coopération et aide humanitaire',
            self::Funds         => 'Fonds et climat',
            self::Organization  => 'Organisation partenaire',
            self::Public        => 'Institution publique',
        };
    }

    /**
     * Libellé localisé pour le site public.
     */
    public function getLabelFor(string $locale = 'fr'): string
    {
        return match ($this) {
            self::UnitedNations => $locale === 'en' ? 'United Nations' : 'Nations Unies',
            self::Cooperation   => $locale === 'en' ? 'Cooperation and humanitarian aid' : 'Coopération et aide humanitaire',
            self::Funds         => $locale === 'en' ? 'Funds and climate' : 'Fonds et climat',
            self::Organization  => $locale === 'en' ? 'Partner organisation' : 'Organisation partenaire',
            self::Public        => $locale === 'en' ? 'Public institution' : 'Institution publique',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::UnitedNations => 'info',
            self::Cooperation   => 'success',
            self::Funds         => 'warning',
            self::Organization  => 'primary',
            self::Public        => 'gray',
        };
    }
}