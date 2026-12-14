<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Partner;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Page publique « Fiche domaine » (DomaineController@show) — pages.domaines-show.
 *
 * Deux volets :
 *  1. le contrat JavaScript de la fiche (oaat.js §30) — compteurs [data-c],
 *     liens [data-href-fr], partage .sh, apparition des sections ;
 *  2. le rendu réel de la vue : on sert /fr/domaines/logistique et /en/... et on
 *     vérifie que toutes les sections de la maquette (hors documents) sont
 *     présentes, bilingues, sans traduction JS inline (data-en).
 */
class DomaineShowTest extends TestCase
{
    use RefreshDatabase;

    private function makeDomain(array $attributes = []): Domain
    {
        return Domain::create(array_merge([
            'name' => ['fr' => 'Logistique', 'en' => 'Logistics'],
            'slug' => 'logistique',
            'position' => 3,
            'intro' => [
                'fr' => 'Routes de desserte agricole, ponts, dalots et infrastructures publiques et sociales.',
                'en' => 'Farm-access roads, bridges, culverts and public and social infrastructure.',
            ],
            'interventions' => [
                'fr' => [
                    'Réhabilitation des infrastructures de base',
                    'Aménagement des routes de desserte agricole',
                ],
                'en' => [
                    'Rehabilitation of basic infrastructure',
                    'Development of farm access roads',
                ],
            ],
        ], $attributes));
    }

    private function makeProject(Domain $domain, array $attributes = []): Project
    {
        return Project::create(array_merge([
            'domain_id' => $domain->id,
            'title' => ['fr' => 'Route de 38 km Numbi–Ziralo', 'en' => '38 km Numbi–Ziralo road'],
            'slug' => 'route-numbi-ziralo',
            'status' => 'completed',
            'country' => 'RD Congo',
            'city' => 'Kalehe',
            'start_date' => '2013-01-01',
            'end_date' => '2013-12-31',
            'budget_amount' => 320966,
            'budget_currency' => 'USD',
            'beneficiaries_count' => 21590,
            'beneficiaries_unit' => 'personnes',
            'published_at' => now(),
        ], $attributes));
    }

    public function test_le_script_public_contient_le_moteur_de_la_fiche_domaine(): void
    {
        $js = file_get_contents(public_path('js/oaat.js'));

        $this->assertNotFalse($js, 'public/js/oaat.js est introuvable.');
        $this->assertStringContainsString('/* 30 Page domaine', $js);

        // Sélecteurs du contrat DOM de la fiche domaine.
        foreach (['[data-c]', '[data-href-fr]', '.sh', 'main > section:not(#top) > div'] as $needle) {
            $this->assertStringContainsString($needle, $js, "Le JS §30 ne référence pas : {$needle}");
        }

        // data-c est surchargé ailleurs (onglets <button>, cartes <article>) : exclus.
        $this->assertStringContainsString("!e.matches('button,article')", $js);

        // data-y = année sans séparateur ; sinon locale fr/en (toLocaleString).
        $this->assertStringContainsString('e.dataset.y!=null?String(n)', $js);
        $this->assertStringContainsString("n.toLocaleString(dmLoc())", $js);
    }

    public function test_la_fiche_domaine_rend_toutes_les_sections_de_la_maquette(): void
    {
        $domaine = $this->makeDomain();
        $projet = $this->makeProject($domaine);

        // Un partenaire (bailleur) pour la section « Partenaires ».
        $bailleur = Partner::create(['name' => 'AAP', 'category' => 'coop']);
        $projet->partners()->attach($bailleur->id, ['role' => 'funder']);

        // Un projet à financer pour la section « Projet à financer ».
        $this->makeProject($domaine, [
            'slug' => 'amenagement-huit-territoires',
            'title' => ['fr' => 'Aménagement des huit territoires', 'en' => 'Planning of eight territories'],
            'status' => 'awaiting_funding',
            'objectives' => ['fr' => 'Relance des travaux.', 'en' => 'Relaunch of works.'],
            'start_date' => '2026-01-01',
            'end_date' => '2030-12-31',
        ]);

        // Un second domaine pour la section « Autres domaines d'intervention ».
        $this->makeDomain([
            'name' => ['fr' => 'Santé', 'en' => 'Health'],
            'slug' => 'sante',
            'position' => 1,
        ]);

        $response = $this->get('/fr/domaines/logistique');

        $response->assertOk();
        $response->assertSee('Logistique');                          // héro + fil d'Ariane
        $response->assertSee('Routes de desserte agricole');         // accroche (intro)
        $response->assertSee('Nos interventions');
        $response->assertSee('Réhabilitation des infrastructures de base');
        $response->assertSee('Projet à financer');
        $response->assertSee('Aménagement des huit territoires');    // projet mis en avant
        $response->assertSee('Projets réalisés');
        $response->assertSee('Route de 38 km Numbi–Ziralo');         // réalisation
        $response->assertSee('320 966 USD');                         // méta de la réalisation
        $response->assertSee('Partenaires');
        $response->assertSee('AAP');                                 // partenaire dédupliqué
        $response->assertSee('Autres domaines d’intervention');
        $response->assertSee('Santé');                               // autre domaine

        // Contrat DOM (oaat.js §30) servi par le rendu.
        $response->assertSee('data-c="1"', false);
        $response->assertSee('data-y', false);
        $response->assertSee('data-href-fr', false);
        $response->assertSee('id="cpi"', false);

        // La section « Documents du domaine » est volontairement absente.
        $this->assertStringNotContainsString('Documents du domaine', $response->getContent());
    }

    public function test_la_fiche_domaine_est_bilingue_et_sans_traduction_js_inline(): void
    {
        $domaine = $this->makeDomain();
        $this->makeProject($domaine);

        $en = $this->get('/en/domaines/logistique');

        $en->assertOk()
            ->assertSee('Logistics')
            ->assertSee('Completed projects')
            ->assertSee('38 km Numbi–Ziralo road');

        $fr = $this->get('/fr/domaines/logistique');

        $fr->assertOk()->assertSee('Projets réalisés');

        // Plus aucune traduction JavaScript inline (data-en) dans la page.
        $this->assertStringNotContainsString('data-en=', $fr->getContent());
        $this->assertStringNotContainsString('data-en=', $en->getContent());
    }

    public function test_un_domaine_inconnu_renvoie_404(): void
    {
        $this->get('/fr/domaines/inexistant')->assertNotFound();
    }
}
