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