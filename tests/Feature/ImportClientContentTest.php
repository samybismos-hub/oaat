<?php

namespace Tests\Feature;

use App\Models\Actuality;
use App\Models\Domain;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Support\Import\ClientContentException;
use App\Support\Import\ClientContentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Import du contenu client — sections métier (settings, team, partners,
 * domains, projects + pivot, actualities).
 *
 * Contract défendu : validation intégrale AVANT toute écriture, aucune
 * réécriture d'un contenu déjà en base, aucune ligne pivot modifiée, création
 * seulement quand la clé d'idempotence n'existe pas.
 *
 * Les fixtures (tests/Fixtures/client) sont indépendantes du contenu réel :
 * modifier database/data/client/*.json ne doit jamais casser ces tests.
 */
class ImportClientContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['oaat.import_manifest' => storage_path('framework/testing/import-manifest.json')]);
        @unlink((string) config('oaat.import_manifest'));
    }

    private function fixture(): string
    {
        return base_path('tests/Fixtures/client');
    }

    private function importer(): ClientContentImporter
    {
        return app(ClientContentImporter::class);
    }

    public function test_une_base_vierge_recoit_toutes_les_sections_avec_leurs_traductions(): void
    {
        $stats = $this->importer()->import($this->fixture());

        $this->assertSame(1, $stats['settings']['created']);
        $this->assertSame(2, $stats['team']['created']);
        $this->assertSame(2, $stats['partners']['created']);
        $this->assertSame(1, $stats['domains']['created']);
        $this->assertSame(1, $stats['projects']['created']);
        $this->assertSame(1, $stats['actualities']['created']);

        $setting = Setting::current();

        $this->assertSame('Organisation de test', $setting->getTranslation('organisation_name', 'fr'));
        $this->assertSame('contact@test.example', $setting->email);
        $this->assertSame(['+000 000 000'], $setting->phones);
        $this->assertSame(['Adresse de test, RD Congo'], $setting->getTranslation('addresses', 'fr'));

        $domain = Domain::where('slug', 'domaine-de-test')->firstOrFail();

        $this->assertSame('Domaine de test', $domain->getTranslation('name', 'fr'));
        $this->assertSame('Test domain', $domain->getTranslation('name', 'en'));
        $this->assertSame(['Intervention de test importée'], $domain->getTranslation('interventions', 'fr'));
        $this->assertSame('<p>Corps de domaine de test importé.</p>', $domain->getTranslation('body', 'fr'));

        $project = Project::where('slug', 'projet-de-test')->firstOrFail();

        $this->assertSame('ongoing', $project->status?->value);
        $this->assertSame('domaine-de-test', $project->domain?->slug);
        $this->assertSame('2024-01-01', $project->start_date->toDateString());
        $this->assertSame('Imported test project', $project->getTranslation('title', 'en'));
        $this->assertSame('Crédit photo de test', $project->getTranslation('credit_photo', 'fr'));
        $this->assertSame('Composante de test', $project->composantes[0]['nom_fr']);

        $actuality = Actuality::where('slug', 'actualite-de-test')->firstOrFail();

        $this->assertSame('projet', $actuality->category?->value);
        $this->assertTrue($actuality->is_featured);
        $this->assertSame('Résumé de test importé.', $actuality->summary('fr'));
    }

    public function test_un_second_import_ne_reecrit_jamais_un_contenu_modifie(): void
    {
        $this->importer()->import($this->fixture());

        $domain = Domain::where('slug', 'domaine-de-test')->firstOrFail();
        $domain->setTranslation('intro', 'fr', 'Introduction validée par le client.')->save();
        $frozen = $domain->fresh()->updated_at->toDateTimeString();

        $second = $this->importer()->import($this->fixture());

        $this->assertSame(0, $second['domains']['filled']);
        $this->assertGreaterThan(0, $second['domains']['skipped']);
        $this->assertSame('Introduction validée par le client.', $domain->fresh()->getTranslation('intro', 'fr'));
        $this->assertSame($frozen, $domain->fresh()->updated_at->toDateTimeString());
    }

    public function test_un_domaine_introuvable_annule_tout_l_import(): void
    {
        $directory = $this->temporaryImportDirectory([
            'domains.json' => [
                ['slug' => 'domaine-de-test', 'name' => ['fr' => 'Domaine de test']],
            ],
            'projects.json' => [
                $this->projectRecord('projet-valide', 'domaine-de-test'),
                $this->projectRecord('projet-invalide', 'domaine-inexistant'),
            ],
        ]);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertSame('projet-invalide', $exception->recordName());
            $this->assertSame('projects.json', $exception->jsonFile());
            $this->assertStringContainsString('domaine-inexistant', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, Project::count(), 'Validation avant écriture : aucun projet partiel.');
        $this->assertSame(0, Domain::count(), 'Le domaine valide du même lot n\'est pas écrit non plus.');
    }

    public function test_un_partenaire_introuvable_annule_tout_l_import(): void
    {
        $directory = $this->temporaryImportDirectory([
            'domains.json' => [
                ['slug' => 'domaine-de-test', 'name' => ['fr' => 'Domaine de test']],
            ],
            'partners.json' => [
                ['name' => 'Partenaire de test', 'category' => 'org'],
            ],
            'projects.json' => [
                $this->projectRecord('projet-valide', 'domaine-de-test', ['Partenaire de test' => 'funder']),
                $this->projectRecord('projet-invalide', 'domaine-de-test', ['Partenaire inexistant' => 'funder']),
            ],
        ]);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertSame('projet-invalide', $exception->recordName());
            $this->assertStringContainsString('Partenaire inexistant', $exception->getMessage());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, Project::count());
        $this->assertSame(0, DB::table('project_partner')->count());
    }

    public function test_les_roles_de_partenaires_sont_relus_depuis_la_table_pivot(): void
    {
        $this->importer()->import($this->fixture());

        $project = Project::where('slug', 'projet-de-test')->firstOrFail();

        $roles = [];

        foreach ($project->partners as $partner) {
            $roles[$partner->name] = $partner->pivot?->role?->value;
        }

        $this->assertSame('implementer', $roles['Partenaire de test']);
        $this->assertArrayHasKey('Bailleur de test', $roles, 'Un rôle null est accepté (colonne pivot nullable).');
        $this->assertNull($roles['Bailleur de test']);
    }

    public function test_la_simulation_annonce_sans_ecrire(): void
    {
        $stats = $this->importer()->import($this->fixture(), dryRun: true);

        $this->assertGreaterThan(0, $stats['domains']['filled']);
        $this->assertGreaterThan(0, $stats['projects']['filled']);

        $this->assertSame(0, Domain::count());
        $this->assertSame(0, Project::count());
        $this->assertSame(0, Setting::query()->count());
        $this->assertSame(0, Actuality::count());
    }

    public function test_le_manifeste_evite_de_rejouer_un_import_deja_applique(): void
    {
        $this->artisan('oaat:import-client', ['--path' => $this->fixture()])->assertExitCode(0);

        $this->assertNotNull(Setting::current());
        $this->assertSame(1, Domain::count());

        $this->artisan('oaat:import-client', ['--path' => $this->fixture()])
            ->expectsOutputToContain('déjà appliqué')
            ->assertExitCode(0);

        $this->assertSame(1, Domain::count());
        $this->assertSame(1, Project::count());
    }

    public function test_force_rejoue_l_import_sans_rien_creer_ni_reecrire(): void
    {
        $this->artisan('oaat:import-client', ['--path' => $this->fixture()])->assertExitCode(0);

        $stats = $this->importer()->import($this->fixture());

        $this->assertSame(0, $stats['domains']['created']);
        $this->assertSame(0, $stats['domains']['filled']);
        $this->assertGreaterThan(0, $stats['domains']['skipped']);
        $this->assertSame(1, Domain::count());
    }

    public function test_un_identifiant_ou_une_cle_etrangere_sont_refuses(): void
    {
        $directory = $this->temporaryImportDirectory([
            'team.json' => [
                ['name' => 'Membre interdit', 'id' => 42],
            ],
        ]);

        try {
            $this->importer()->import($directory);
            $this->fail('Une exception de contenu client était attendue.');
        } catch (ClientContentException $exception) {
            $this->assertSame('Membre interdit', $exception->recordName());
            $this->assertSame('id', $exception->fieldName());
        } finally {
            $this->removeDirectory($directory);
        }

        $this->assertSame(0, TeamMember::count());
    }

    /**
     * Enregistrement minimal de projet valide hors domaine/partenaires.
     *
     * @param  array<string, ?string>  $partners
     * @return array<string, mixed>
     */
    private function projectRecord(string $slug, string $domain, array $partners = []): array
    {
        $record = [
            'slug' => $slug,
            'domain' => $domain,
            'status' => 'ongoing',
            'title' => ['fr' => "Projet {$slug}"],
        ];

        if ($partners !== []) {
            $record['partners'] = $partners;
        }

        return $record;
    }

    /**
     * Crée un répertoire d'import jetable. Chaque entrée `_readme` est ajoutée
     * d'office : le contrat accepte les métadonnées, jamais les données
     * réelles du client.
     *
     * @param  array<string, list<array<string, mixed>>>  $files
     */
    private function temporaryImportDirectory(array $files): string
    {
        $directory = sys_get_temp_dir().'/oaat-import-'.uniqid('', true);

        mkdir($directory, 0777, true);

        foreach ($files as $file => $payload) {
            file_put_contents(
                $directory.'/'.$file,
                json_encode(array_merge([['_readme' => 'Fixture jetable']], $payload), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            );
        }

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
