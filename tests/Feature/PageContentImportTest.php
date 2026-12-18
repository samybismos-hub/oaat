<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\Import\ClientContentException;
use App\Support\Import\ClientContentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Import du contenu client (`oaat:import-client`) — section pages.
 *
 * Contrat défendu ici : remplissage seul-si-vide, par champ et par langue.
 * L'import ne crée rien, n'écrase rien, ne touche jamais l'identité de la page
 * (slug, title, meta_*) et valide tout le fichier avant la moindre écriture.
 *
 * Les fixtures (tests/Fixtures/client) sont volontairement indépendantes du
 * contenu client réel : modifier database/data/client/pages.json ne doit
 * jamais casser ces tests.
 */
class PageContentImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Le manifeste d'import ne doit jamais écrire dans storage/ réel.
        config(['oaat.import_manifest' => storage_path('framework/testing/import-manifest.json')]);
    }

    private function fixture(): string
    {
        return base_path('tests/Fixtures/client');
    }

    private function page(string $slug = 'organisation'): Page
    {
        return Page::where('slug', $slug)->firstOrFail();
    }

    private function importer(): ClientContentImporter
    {
        return app(ClientContentImporter::class);
    }

    public function test_l_import_remplit_les_champs_vides_sans_toucher_a_l_identite(): void
    {
        $page = $this->page();

        // État de départ : la migration n'a créé qu'un squelette.
        $this->assertSame('', $page->bodyFor('fr'));
        $this->assertCount(0, $page->timelineFor('fr'));

        $stats = $this->importer()->import($this->fixture());

        $this->assertSame(0, $stats['pages']['created'], 'L\'import ne crée aucune ligne.');
        $this->assertGreaterThan(0, $stats['pages']['filled']);

        $page->refresh();

        $this->assertStringContainsString('Présentation de test importée.', $page->bodyFor('fr'));
        $this->assertSame('<p>Imported test vision.</p>', $page->visionFor('en'));
        $this->assertCount(1, $page->timelineFor('fr'));
        $this->assertSame('Fondation de test', $page->timelineFor('fr')[0]['title']);

        // Identité et SEO : propriété du squelette, jamais importés.
        $this->assertSame("L'Organisation", $page->getTranslation('title', 'fr'));
        $this->assertNotSame('', $page->seoDescription('fr'));
    }

    public function test_l_import_ne_remplace_jamais_un_champ_deja_rempli(): void
    {
        // `domaines` ne reçoit du JSON que `competences`. On simule un contenu
        // déjà saisi dans Filament (corps ET compétences) : l'import ne doit
        // alors plus rien écrire du tout, donc ne pas toucher `updated_at`.
        $page = $this->page('domaines');
        $page->setTranslation('body', 'fr', '<p>Texte validé par le client.</p>')->save();
        $page->setTranslation('body', 'en', '<p>Client-validated text.</p>')->save();
        $page->setTranslation('competences', 'fr', [
            ['titre' => 'Compétence validée par le client', 'texte' => 'Texte client.'],
        ])->save();
        $page->setTranslation('competences', 'en', [
            ['titre' => 'Client-validated skill', 'texte' => 'Client text.'],
        ])->save();
        $frozen = $page->fresh()->updated_at;

        $this->importer()->import($this->fixture());

        $page->refresh();

        $this->assertSame('<p>Texte validé par le client.</p>', $page->getTranslations('body')['fr']);
        $this->assertSame('<p>Client-validated text.</p>', $page->getTranslations('body')['en']);
        $this->assertCount(1, $page->competencesFor('fr'));
        $this->assertSame(
            'Compétence validée par le client',
            $page->competencesFor('fr')[0]['titre'],
            'La compétence du client n\'est jamais remplacée par la fixture.',
        );
        $this->assertSame('Client-validated skill', $page->competencesFor('en')[0]['titre']);
        $this->assertSame(
            $frozen->toDateTimeString(),
            $page->updated_at->toDateTimeString(),
            'Aucune écriture utile ne doit toucher updated_at.',
        );
    }

    public function test_l_import_remplit_la_langue_manquante_sans_toucher_a_l_autre(): void
    {
        $page = $this->page();
        $page->setTranslation('body', 'fr', '<p>Version française relue.</p>')->save();

        $this->importer()->import($this->fixture());

        $translations = $page->fresh()->getTranslations('body');

        $this->assertSame('<p>Version française relue.</p>', $translations['fr']);
        $this->assertSame('<h2>Test history</h2><p>Imported test presentation.</p>', $translations['en']);
    }

    public function test_l_import_est_idempotent(): void
    {
        $this->importer()->import($this->fixture());

        $frozen = $this->page()->updated_at->toDateTimeString();

        $second = $this->importer()->import($this->fixture());

        $this->assertSame(0, $second['pages']['filled'], 'Un second import ne remplit plus rien.');
        $this->assertGreaterThan(0, $second['pages']['skipped']);
        $this->assertSame($frozen, $this->page()->updated_at->toDateTimeString());
    }

    public function test_un_slug_inconnu_annule_tout_l_import(): void
    {
        $directory = $this->temporaryImportDirectory([
            'organisation' => ['body' => ['fr' => '<p>Ne doit jamais être écrit.</p>']],
            'page-inexistante' => ['body' => ['fr' => '<p>Slug inconnu.</p>']],
        ]);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertSame('page-inexistante', $exception->recordName());
            $this->assertSame('pages.json', $exception->jsonFile());
            $this->assertStringContainsString('oaat:pages provision', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        // Validation avant écriture : la page valide du même fichier est intacte.
        $this->assertSame('', $this->page()->bodyFor('fr'));
    }

    public function test_la_simulation_n_ecrit_rien_en_base(): void
    {
        $stats = $this->importer()->import($this->fixture(), dryRun: true);

        $this->assertGreaterThan(0, $stats['pages']['filled'], 'La simulation annonce ce qui serait fait.');
        $this->assertSame('', $this->page()->bodyFor('fr'));
        $this->assertCount(0, $this->page()->timelineFor('fr'));
    }

    public function test_migration_puis_import_produit_la_page_complete(): void
    {
        // Chemin réel de production : `migrate` (squelette) puis import.
        $this->artisan('oaat:import-client', ['--path' => $this->fixture(), '--force' => true])
            ->assertExitCode(0);

        $this->get(route('organisation', ['locale' => 'fr']))
            ->assertOk()
            ->assertSee('Présentation de test importée.')
            ->assertSee('Vision de test importée.')
            ->assertSee('Mission de test importée.')
            ->assertSee('Fondation de test')
            ->assertSee('Zone de test');
    }

    /**
     * Crée un répertoire d'import jetable contenant `pages.json`.
     *
     * @param  array<string, mixed>  $payload
     */
    private function temporaryImportDirectory(array $payload): string
    {
        $directory = sys_get_temp_dir().'/oaat-import-'.uniqid('', true);

        mkdir($directory, 0777, true);

        file_put_contents(
            $directory.'/pages.json',
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        return $directory;
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory.'/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($directory);
    }
}
