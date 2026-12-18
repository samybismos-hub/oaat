<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Support\Import\ClientContentException;
use App\Support\Import\ClientContentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

/**
 * Section `documents` du lot client : métadonnées JSON + fichiers binaires.
 *
 * Le contrat est le même que pour les autres sections (validation intégrale
 * avant écriture, remplissage seul-si-vide, jamais de remplacement), avec deux
 * garanties propres aux binaires :
 *  - un fichier absent, une extension interdite ou un chemin relatif annulent
 *    tout le lot (aucune ligne, aucun média) ;
 *  - une pièce jointe déjà téléversée dans Filament n'est jamais remplacée ;
 *  - `--dry-run` n'écrit ni ligne ni fichier.
 *
 * Les fixtures vivent dans `tests/Fixtures/client-documents` : elles sont
 * indépendantes du contenu réel livré (`database/data/client`).
 */
class ImportDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['oaat.import_manifest' => storage_path('framework/testing/import-manifest.json')]);
        @unlink((string) config('oaat.import_manifest'));

        Storage::fake('public');
    }

    private function fixture(): string
    {
        return base_path('tests/Fixtures/client-documents');
    }

    private function importer(): ClientContentImporter
    {
        return app(ClientContentImporter::class);
    }

    public function test_l_import_cree_les_documents_et_attache_leur_fichier(): void
    {
        $stats = $this->importer()->import($this->fixture());

        $this->assertSame(2, $stats['documents']['created']);

        $document = Document::where('title->fr', 'Document de test')->firstOrFail();

        $this->assertSame('Test document', $document->getTranslation('title', 'en'));
        $this->assertSame('rapport', $document->type?->value);
        $this->assertSame('inst', $document->theme?->value);
        $this->assertSame('2026-12-01', $document->published_at?->toDateString());

        $media = $document->getFirstMedia('file');

        $this->assertNotNull($media, 'Le binaire doit être attaché à la création.');
        $this->assertSame('fiche-test.pdf', $media->file_name);
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot());

        // Un document sans `file` reste un brouillon de catalogue : c'est la
        // forme des trois fiches de référence du DocumentSeeder.
        $brouillon = Document::where('title->fr', 'Document de test sans fichier')->firstOrFail();

        $this->assertNull($brouillon->published_at);
        $this->assertCount(0, $brouillon->getMedia('file'));
    }

    public function test_un_second_import_ne_remplace_jamais_une_piece_jointe(): void
    {
        $this->importer()->import($this->fixture());

        $document = Document::where('title->fr', 'Document de test')->firstOrFail();

        // Le client téléverse une nouvelle version dans Filament : l'import ne
        // doit pas la remplacer par le fichier du lot.
        $document->addMediaFromString('%PDF-1.4 version validée par le client')
            ->usingFileName('version-client.pdf')
            ->toMediaCollection('file');

        $second = $this->importer()->import($this->fixture());

        $this->assertSame(0, $second['documents']['created']);

        $document = $document->fresh();

        $this->assertSame('version-client.pdf', $document->getFirstMedia('file')->file_name);
        $this->assertCount(1, $document->getMedia('file'), 'La collection est singleFile.');
    }

    public function test_la_simulation_n_ecrit_ni_ligne_ni_fichier(): void
    {
        $stats = $this->importer()->import($this->fixture(), dryRun: true);

        $this->assertGreaterThan(0, $stats['documents']['filled']);

        $this->assertSame(0, Document::count());
        $this->assertSame(0, Media::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_un_fichier_absent_annule_tout_le_lot(): void
    {
        $directory = $this->temporaryImportDirectory([
            [
                'file' => 'fiche-test.pdf',
                'title' => ['fr' => 'Document valide'],
            ],
            [
                'file' => 'absent.pdf',
                'title' => ['fr' => 'Document introuvable'],
            ],
        ], ['fiche-test.pdf']);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertStringContainsString('fichier introuvable', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, Document::count(), 'Validation avant écriture : aucun document partiel.');
        $this->assertSame(0, Media::query()->count());
    }

    public function test_une_extension_interdite_est_rejetee(): void
    {
        $directory = $this->temporaryImportDirectory([
            ['file' => 'script.exe', 'title' => ['fr' => 'Programme']],
        ], ['script.exe']);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertStringContainsString('extension', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, Document::count());
    }

    public function test_un_chemin_relatif_est_refuse(): void
    {
        $directory = $this->temporaryImportDirectory([
            ['file' => '../secret.pdf', 'title' => ['fr' => 'Chemin interdit']],
        ]);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertStringContainsString('nom de fichier simple', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, Document::count());
    }

    public function test_un_titre_livre_deux_fois_est_rejete(): void
    {
        $directory = $this->temporaryImportDirectory([
            ['title' => ['fr' => 'Doublon']],
            ['title' => ['fr' => 'Doublon']],
        ]);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertStringContainsString('livré deux fois', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, Document::count());
    }

    public function test_le_titre_francais_est_obligatoire(): void
    {
        $directory = $this->temporaryImportDirectory([
            ['title' => ['en' => 'English only']],
        ]);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertStringContainsString('française est obligatoire', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, Document::count());
    }

    public function test_l_export_avec_binaires_se_reimporte_a_l_identique(): void
    {
        $directory = sys_get_temp_dir().'/oaat-documents-'.uniqid('', true);

        $document = Document::create([
            'title' => ['fr' => 'Rapport exporté', 'en' => 'Exported report'],
            'type' => 'rapport',
            'theme' => 'inst',
            'published_at' => '2026-12-01 00:00:00',
        ]);

        $document->addMediaFromString('%PDF-1.4 rapport exporté')
            ->usingFileName('rapport-exporte.pdf')
            ->toMediaCollection('file');

        try {
            $this->artisan('oaat:export-client', [
                '--path' => $directory,
                '--section' => 'documents',
                '--with-files' => true,
            ])->assertExitCode(0);

            $this->assertFileExists($directory.'/documents.json');
            $this->assertFileExists($directory.'/documents/rapport-exporte.pdf');
            $this->assertFileDoesNotExist($directory.'/documents.json.tmp');

            // Base et disque vidés : l'import doit restaurer la ligne ET le fichier.
            Media::query()->each(fn (Media $media): mixed => $media->delete());
            Document::query()->delete();

            $this->assertSame(0, Document::count());

            $this->importer()->import($directory);

            $restored = Document::where('title->fr', 'Rapport exporté')->firstOrFail();
            $media = $restored->getFirstMedia('file');

            $this->assertNotNull($media);
            $this->assertSame('rapport-exporte.pdf', $media->file_name);
            Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
            $this->assertSame('2026-12-01', $restored->published_at?->toDateString());
        } finally {
            $this->removeDirectory($directory);
        }
    }

    /**
     * Répertoire d'import jetable : un `documents.json` et, au besoin, des
     * binaires factices dans `documents/`.
     *
     * @param  list<array<string, mixed>>  $records
     * @param  list<string>  $binaries
     */
    private function temporaryImportDirectory(array $records, array $binaries = []): string
    {
        $directory = sys_get_temp_dir().'/oaat-import-'.uniqid('', true);

        mkdir($directory, 0777, true);
        mkdir($directory.'/documents', 0777, true);

        file_put_contents(
            $directory.'/documents.json',
            json_encode(array_merge([['_readme' => 'Fixture jetable']], $records), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        foreach ($binaries as $binary) {
            file_put_contents($directory.'/documents/'.$binary, '%PDF-1.4 '.$binary);
        }

        return $directory;
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory.'/documents/*') ?: [] as $file) {
            @unlink($file);
        }

        foreach (glob($directory.'/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($directory.'/documents');
        @rmdir($directory);
    }

}
