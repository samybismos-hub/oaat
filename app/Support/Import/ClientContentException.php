<?php

namespace App\Support\Import;

use RuntimeException;

/**
 * Erreur d'import du contenu client.
 *
 * Le message est destiné à être affiché tel quel (console ou écran de
 * déploiement) : il nomme le fichier, l'enregistrement, le champ et l'action à
 * mener. Exemple :
 *   pages.json[organisation] (champ « zones ») : page absente — lancez
 *   « php artisan oaat:pages provision ».
 */
final class ClientContentException extends RuntimeException
{
    private function __construct(
        string $message,
        private readonly ?string $jsonFile = null,
        private readonly ?string $recordName = null,
        private readonly ?string $fieldName = null,
    ) {
        parent::__construct($message);
    }

    /**
     * Erreur de fichier (fichier manquant, illisible ou JSON invalide).
     */
    public static function forFile(string $jsonFile, string $message): self
    {
        return new self(sprintf('%s : %s', $jsonFile, $message), jsonFile: $jsonFile);
    }

    /**
     * Erreur portant sur un enregistrement entier (page, projet, partenaire…).
     */
    public static function forRecord(string $jsonFile, string $record, string $message): self
    {
        return new self(
            sprintf('%s[%s] : %s', $jsonFile, $record, $message),
            jsonFile: $jsonFile,
            recordName: $record,
        );
    }

    /**
     * Erreur portant sur un champ précis d'un enregistrement.
     */
    public static function forField(string $jsonFile, string $record, string $field, string $message): self
    {
        return new self(
            sprintf('%s[%s] (champ « %s ») : %s', $jsonFile, $record, $field, $message),
            jsonFile: $jsonFile,
            recordName: $record,
            fieldName: $field,
        );
    }

    public function jsonFile(): ?string
    {
        return $this->jsonFile;
    }

    public function recordName(): ?string
    {
        return $this->recordName;
    }

    public function fieldName(): ?string
    {
        return $this->fieldName;
    }
}
