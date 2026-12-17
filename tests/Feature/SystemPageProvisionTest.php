<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\Pages\SystemPageProvisioner;
use App\Support\Pages\SystemPages;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Amorçage des pages système (option B — provisioner + migration d'amorçage).
 *
 * L'invariant défendu par ces tests est le suivant :
 *
 *   `php artisan migrate` seul doit produire un site dont toutes les routes
 *   adossées à une page répondent, sans qu'aucun seeder n'ait été lancé.
 *
 * C'est ce filet qui manquait : les pages n'étaient créées que par PageSeeder,
 * donc toute base fraîchement migrée (et toute production) renvoyait un 404 sur
 * /organisation, dont le contrôleur appelle `firstOrFail()`.
 *
 * Aucun test ne doit ici appeler de seeder avant de vérifier l'invariant :
 * `RefreshDatabase` joue uniquement les migrations.
 */
class SystemPageProvisionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Routes publiques adossées à une page système, avec le nom de la page
     * attendue en base (le slug de la page est celui de la clé).
     *
     * @return array<string, string> nom de route => slug de la page
     */
    private function routes(): array
    {
        return [
            'accueil' => 'accueil',
            'organisation' => 'organisation',
            'projets.index' => 'projets',
            'domaines.index' => 'domaines',
            'actualites.index' => 'actualites',
            'documents.index' => 'documents',
            'partenaires' => 'partenaires',
        ];
    }

    public function test_les_migrations_seules_creent_les_sept_pages_systeme(): void
    {
        // Les pages ne sont pas forcément insérées dans l'ordre des définitions :
        // partenaires et actualites viennent des migrations de contenu de
        // décembre 2026, qui s'exécutent avant celle-ci. On compare donc
        // l'ensemble, pas l'ordre.
        $slugs = Page::orderBy('id')->pluck('slug')->all();
        sort($slugs);

        $this->assertSame(
            ['accueil', 'actualites', 'documents', 'domaines', 'organisation', 'partenaires', 'projets'],
            $slugs,
        );

        $this->assertSame([], app(SystemPageProvisioner::class)->missing());
    }

    public function test_les_routes_adossees_aux_pages_systeme_repondent_200_apres_migration_seule(): void
    {
        foreach (['fr', 'en'] as $locale) {
            foreach ($this->routes() as $route => $slug) {
                $this->get(route($route, ['locale' => $locale]))
                    ->assertOk();
            }
        }
    }

    public function test_la_migration_n_amorce_aucun_fait_client(): void
    {
        $organisation = Page::where('slug', 'organisation')->firstOrFail();

        // Squelette : identité et SEO présents dès la migration.
        $this->assertSame("L'Organisation", $organisation->getTranslation('title', 'fr'));
        $this->assertSame('The Organisation', $organisation->getTranslation('title', 'en'));
        $this->assertNotSame('', $organisation->seoDescription('fr'));

        // Aucun fait client : ni présentation, ni vision/mission, ni historique,
        // ni reconnaissance, ni zone. Ces données viennent de l'import.
        $this->assertSame('', $organisation->bodyFor('fr'));
        $this->assertSame('', $organisation->visionFor('fr'));
        $this->assertSame('', $organisation->missionFor('fr'));
        $this->assertSame([], $organisation->timelineFor('fr'));
        $this->assertSame([], $organisation->recognitionsFor('fr'));
        $this->assertSame([], $organisation->zonesFor('fr'));

        $domaines = Page::where('slug', 'domaines')->firstOrFail();

        $this->assertSame([], $domaines->competencesFor('fr'));
        $this->assertNotSame('', $domaines->seoDescription('fr'));
    }

    public function test_le_squelette_ne_contient_que_des_cles_de_structure(): void
    {
        // Verrou anti-retour du blob : une page du squelette ne peut porter
        // qu'une identité, un SEO et — au plus — une phrase de rôle. Tout fait
        // client (histoire, zones, chiffres, compétences) est un contenu
        // d'import, jamais du code (PATTERNS §20).
        $allowed = ['slug', 'title', 'meta_title', 'meta_description', 'body'];

        foreach (SystemPages::definitions() as $definition) {
            $this->assertSame(
                [],
                array_diff(array_keys($definition), $allowed),
                "Clés non structurelles dans la page {$definition['slug']}",
            );
        }
    }

    public function test_l_organisation_n_expose_aucun_jeu_de_donnees_editorial(): void
    {
        $organisation = collect(SystemPages::definitions())->firstWhere('slug', 'organisation');

        $this->assertSame(
            [],
            array_intersect(
                array_keys($organisation),
                ['timeline', 'recognitions', 'zones', 'vision', 'mission', 'competences'],
            ),
        );

        // Même contrat de création que les autres pages du squelette : un slug,
        // un titre, un SEO — et pas de corps riche imposé.
        $this->assertArrayNotHasKey('body', $organisation);
    }

    public function test_les_slugs_systeme_sont_ceux_du_squelette(): void
    {
        // Page::SYSTEM_SLUGS est une constante : on la verrouille ici contre
        // toute divergence avec la source unique des définitions.
        $this->assertSame(SystemPages::slugs(), Page::SYSTEM_SLUGS);
    }

    public function test_check_signale_le_contenu_non_importe_sans_echouer(): void
    {
        // La migration ne pose que le squelette : `check` doit le dire (indice
        // d'un import non appliqué) sans échouer, le site restant valide.
        $this->artisan('oaat:pages check')
            ->expectsOutputToContain('Sections éditoriales vides : organisation')
            ->expectsOutputToContain('oaat:import-client')
            ->assertSuccessful();
    }

    public function test_provisionner_ne_reecrit_jamais_un_contenu_existant(): void
    {
        $page = Page::where('slug', 'organisation')->firstOrFail();
        $page->setTranslation('body', 'fr', '<p>Texte corrigé par le client dans Filament.</p>');
        $page->save();

        $result = app(SystemPageProvisioner::class)->provision();

        $this->assertSame([], $result['created'], 'Aucune page ne doit être recréée.');
        $this->assertCount(7, $result['kept']);

        $this->assertSame(
            '<p>Texte corrigé par le client dans Filament.</p>',
            Page::where('slug', 'organisation')->firstOrFail()->getTranslation('body', 'fr'),
        );
    }

    public function test_la_commande_provision_est_idempotente(): void
    {
        $this->artisan('oaat:pages provision')
            ->expectsOutputToContain('Aucune page système à créer')
            ->assertSuccessful();

        $this->assertSame(7, Page::count());
    }

    public function test_la_commande_check_signale_les_pages_manquantes_sans_ecrire(): void
    {
        // Suppression directe en base : elle contourne volontairement le verrou
        // `deleting` du modèle, pour simuler une base incomplète.
        DB::table('pages')->where('slug', 'organisation')->delete();

        $this->artisan('oaat:pages check')
            ->expectsOutputToContain('organisation')
            ->assertFailed();

        // `check` est un audit : rien n'a été écrit.
        $this->assertSame(6, Page::count());

        $this->artisan('oaat:pages provision')
            ->expectsOutputToContain('organisation')
            ->assertSuccessful();

        $this->assertSame(7, Page::count());
        $this->assertSame([], app(SystemPageProvisioner::class)->missing());
    }

    public function test_la_commande_refuse_une_action_inconnue(): void
    {
        $this->artisan('oaat:pages refaire')
            ->expectsOutputToContain('Action inconnue')
            ->assertFailed();
    }

    public function test_le_rollback_de_la_migration_ne_supprime_aucune_page(): void
    {
        $migration = require database_path('migrations/2026_12_16_000000_provision_system_pages.php');

        $migration->down();

        $this->assertSame(7, Page::count());
        $this->assertDatabaseHas('pages', ['slug' => 'organisation']);
    }

    public function test_le_seeder_reutilise_le_contenu_de_reference_sans_le_dupliquer(): void
    {
        $definitions = collect(SystemPages::definitions())->keyBy('slug');

        $this->seed(PageSeeder::class);

        foreach (['accueil', 'organisation', 'projets', 'domaines', 'partenaires', 'actualites', 'documents'] as $slug) {
            $page = Page::where('slug', $slug)->firstOrFail();

            $this->assertSame(
                $definitions[$slug]['title']['fr'],
                $page->getTranslation('title', 'fr'),
                "Titre FR de la page {$slug}",
            );

            $this->assertSame(
                $definitions[$slug]['title']['en'],
                $page->getTranslation('title', 'en'),
                "Titre EN de la page {$slug}",
            );

            if (! array_key_exists('body', $definitions[$slug])) {
                continue; // organisation : son corps est un contenu d'import
            }

            $this->assertSame(
                $definitions[$slug]['body']['fr'],
                $page->getTranslation('body', 'fr'),
                "Corps FR de la page {$slug}",
            );
        }

        $this->assertSame(7, Page::count(), 'Le seeder ne doit pas créer de doublon.');
    }
}
