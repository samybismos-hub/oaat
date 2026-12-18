<?php

namespace App\Support\Import;

use Illuminate\Support\Facades\File;

/**
 * Manifeste du dernier import client appliqué.
 *
 * Fichier : storage/app/imports/client-content.json (hors dépôt git).
 * L'empreinte porte sur l'ensemble des fichiers *.json livrés : dès que le
 * contenu du répertoire change, l'empreinte change et l'import est rejoué.
 * Rejouer reste sans danger : l'import ne fait que remplir les vides.
 */
class ImportManifest
{
    private const DIRECTORY = 'app/imports';

    private const FILE = 'client-content.json';

    public static function default(): self
    {
        return new self((string) (config('oaat.import_manifest') ?: storage_path(self::DIRECTORY.'/'.self::FILE)));
    }

    public function __construct(private readonly string $path) {}

    /**
     * Le contenu livré correspond-il au dernier import enregistré ?
     */
    public function matches(string $directory): bool
    {
        $fingerprint = $this->fingerprint($directory);

        return $fingerprint !== null && ($this->read()['fingerprint'] ?? null) === $fingerprint;
    }

    /**
     * Enregistre l'import qui vient d'être appliqué.
     *
     * @param  array<string, mixed>  $stats
     */
    public function record(string $directory, array $stats): void
    {
        $manifest = [
            'fingerprint' => $this->fingerprint($directory),
            'imported_at' => now()->toIso8601String(),
            'stats' => $stats,
        ];

        File::ensureDirectoryExists(dirname($this->path));

        file_put_contents(
            $this->path,
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL,
        );
    }

    private function fingerprint(string $directory): ?string
    {
        $base = rtrim($directory, '/');
        $files = glob($base.'/*.json') ?: [];

        if ($files === []) {
            return null;
        }

        sort($files);

        // Un binaire remplacé doit rejouer l'import même si les JSON n'ont pas
        // bougé : le contenu de `documents/` entre donc dans l'empreinte.
        $binaries = array_filter(glob($base.'/documents/*') ?: [], 'is_file');
        sort($binaries);

        $hash = hash_init('sha256');

        foreach ($files as $file) {
            hash_update($hash, basename($file)."\0".(file_get_contents($file) ?: '')."\0");
        }

        foreach ($binaries as $file) {
            hash_update($hash, 'documents/'.basename($file)."\0".filesize($file)."\0");
        }

        return hash_final($hash);
    }

    /**
     * @return array<string, mixed>
     */
    private function read(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $manifest = json_decode((string) file_get_contents($this->path), true);

        return is_array($manifest) ? $manifest : [];
    }
}
