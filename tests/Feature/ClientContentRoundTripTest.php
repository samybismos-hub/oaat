<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\Import\ClientContentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aller-retour export → base vidée → import.
 *
 * Garantit que `database/data/client/pages.json` est bien la source de vérité
 * rejouable : ce qui est exporté doit être réimportable à l'identique, et le
 * JSON doit rester versionnable (ni identifiants, ni horodatages).
 */
class ClientContentRoundTripTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        config(['oaat.import_manifest' => storage_path('framework/testing/import-manifest.json')]);

        $this->directory = sys_get_temp_dir().'/oaat-export-'.uniqid('', true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($this->directory);

        parent::tearDown();
    }

    public function test_l_export_produit_un_json_versionnable_sans_identifiants_ni_horodatages(): void
    {
        $page = Page::where('slug', 'organisation')->firstOrFail();
        $page->setTranslation('body', 'fr', '<p>Contenu exporté.</p>')->save();

        $this->artisan('oaat:export-client', ['--path' => $this->directory])
            ->assertExitCode(0);

        $file = $this->directory.'/pages.json';

        $this->assertFileExists($file);
        $this->assertFileDoesNotExist($file.'.tmp', 'Écriture atomique : aucun fichier temporaire ne subsiste.');

        $contents = (string) file_get_contents($file);
        $payload = json_decode($contents, true);

        $this->assertIsArray($payload);
        $this->assertArrayHasKey('_readme', $payload);
        $this->assertSame('<p>Contenu exporté.</p>', $payload['organisation']['body']['fr']);
        $this->assertArrayNotHasKey('id', $payload['organisation']);
        $this->assertArrayNotHasKey('title', $payload['organisation'], 'Le squelette (title, meta_*) n\'est pas exporté.');
        $this->assertStringNotContainsString('created_at', $contents);
        $this->assertStringNotContainsString('updated_at', $contents);
    }

    public function test_l_export_reimporte_restaure_le_contenu(): void
    {
        $page = Page::where('slug', 'organisation')->firstOrFail();
        $page->setTranslation('body', 'fr', '<p>Contenu témoin exporté.</p>')->save();

        $this->artisan('oaat:export-client', ['--path' => $this->directory])
            ->assertExitCode(0);

        $page->setTranslation('body', 'fr', '')->save();
        $this->assertSame('', $page->fresh()->bodyFor('fr'));

        app(ClientContentImporter::class)->import($this->directory);

        $this->assertSame('<p>Contenu témoin exporté.</p>', $page->fresh()->getTranslations('body')['fr']);
    }
}
