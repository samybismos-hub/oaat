<?php

namespace Tests\Feature;

use App\Models\Actuality;
use App\Models\Domain;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Support\Import\ClientContentImporter;
use Database\Seeders\ActualitySeeder;
use Database\Seeders\DomainSeeder;
use Database\Seeders\PartnerSeeder;
use Database\Seeders\ProjectSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\TeamMemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_l_export_des_six_sections_respecte_le_contrat_json(): void
    {
        $this->seedReferenceContent();

        $this->artisan('oaat:export-client', ['--path' => $this->directory])->assertExitCode(0);

        $files = ['settings.json', 'team.json', 'partners.json', 'domains.json', 'projects.json', 'actualities.json'];

        foreach ($files as $file) {
            $path = $this->directory.'/'.$file;

            $this->assertFileExists($path);
            $this->assertFileDoesNotExist($path.'.tmp');

            $contents = (string) file_get_contents($path);

            $this->assertStringNotContainsString('domain_id', $contents);
            $this->assertStringNotContainsString('created_at', $contents);
            $this->assertStringNotContainsString('updated_at', $contents);
        }

        $projects = json_decode((string) file_get_contents($this->directory.'/projects.json'), true);

        $this->assertCount(Project::count() + 1, $projects, 'La première entrée est le _readme.');
        $this->assertArrayHasKey('domain', $projects[1], 'Le domaine est référencé par son slug.');
        $this->assertArrayNotHasKey('id', $projects[1]);
        $this->assertArrayHasKey('partners', $projects[1]);
    }

    public function test_l_export_reimporte_restaure_le_contenu_metier(): void
    {
        $this->seedReferenceContent();

        $before = $this->counts();
        $domain = Project::where('slug', 'ponts-kasandjala-i-et-ii')->firstOrFail();
        $witness = [
            'title' => $domain->getTranslation('title', 'fr'),
            'budget' => (float) $domain->budget_amount,
            'status' => $domain->status?->value,
            'domain' => $domain->domain?->slug,
        ];

        $this->artisan('oaat:export-client', ['--path' => $this->directory])->assertExitCode(0);

        DB::table('project_partner')->delete();
        Project::query()->delete();
        Partner::query()->delete();
        Domain::query()->delete();
        Actuality::query()->delete();
        TeamMember::query()->delete();
        Setting::query()->delete();

        $stats = app(ClientContentImporter::class)->import($this->directory);

        $this->assertSame($before, $this->counts());
        $this->assertSame($before['projects'], $stats['projects']['created']);
        $this->assertSame($before['domains'], $stats['domains']['created']);

        $restored = Project::where('slug', 'ponts-kasandjala-i-et-ii')->firstOrFail();

        $this->assertSame($witness['title'], $restored->getTranslation('title', 'fr'));
        $this->assertSame($witness['budget'], (float) $restored->budget_amount);
        $this->assertSame($witness['status'], $restored->status?->value);
        $this->assertSame($witness['domain'], $restored->domain?->slug);
    }

    /**
     * Amorçage de démonstration (les seeders, seuls détenteurs du contenu
     * aujourd'hui) — sans `DatabaseSeeder` : les pages ne sont pas nécessaires
     * ici et `PageSeeder` importerait le contenu réel.
     */
    private function seedReferenceContent(): void
    {
        $this->seed([
            SettingSeeder::class,
            TeamMemberSeeder::class,
            PartnerSeeder::class,
            DomainSeeder::class,
            ProjectSeeder::class,
            ActualitySeeder::class,
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'settings' => Setting::query()->count(),
            'team' => TeamMember::query()->count(),
            'partners' => Partner::query()->count(),
            'domains' => Domain::query()->count(),
            'projects' => Project::query()->count(),
            'actualities' => Actuality::query()->count(),
            'pivots' => DB::table('project_partner')->count(),
        ];
    }
}
