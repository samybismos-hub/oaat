<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Le thème d'un document (colonne "theme", de type chaîne).
 *
 * À la différence de DocumentType (la nature du document : rapport,
 * attestation, étude…), le thème décrit son sujet transversal : institution,
 * conformité légale et fiscale, droits humains. Il alimente le filtre
 * « Thème » (#th) de la page publique Documents.
 *
 * Comme les autres enums du projet, il évite d'écrire à la main les libellés
 * et les couleurs de pastille. La colonne est nullable : un document sans
 * thème reste possible.
 */
enum DocumentTheme: string implements HasColor, HasLabel
{
    case Institution = 'inst';
    case Compliance = 'conf';
    case Rights = 'droits';

    /**
     * Libellé en français pour l'administration Filament (contrat HasLabel).
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Institution => 'Institution',
            self::Compliance => 'Conformité légale et fiscale',
            self::Rights => 'Droits humains',
        };
    }

    /**
     * Libellé localisé pour le site public (calqué sur ActualityCategory).
     *
     * @param  string  $locale  'fr' ou 'en'.
     */
    public function getLabelFor(string $locale = 'fr'): string
    {
        return match ($this) {
            self::Institution => 'Institution',
            self::Compliance  => $locale === 'en' ? 'Legal and tax compliance' : 'Conformité légale et fiscale',
            self::Rights      => $locale === 'en' ? 'Human rights' : 'Droits humains',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Institution => 'primary',
            self::Compliance => 'warning',
            self::Rights => 'success',
        };
    }
}
