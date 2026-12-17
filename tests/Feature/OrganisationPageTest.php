<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Page publique « Organisation » — contenu 100 % piloté par la base.
 *
 * Le partial _organisation.blade.php ne doit plus contenir aucun texte
 * éditorial : présentation (colonne `body`, éditeur riche), cartes Vision et
 * Mission, sous-titres des sections Reconnaissance et Zones viennent des
 * colonnes de la page ; le fondateur vient de TeamMember ; la carte d'identité
 * est dérivée de config/oaat.php, des zones et des paramètres du site.
 *
 * Invariant défendu ici : une colonne vidée n'affiche RIEN (ni texte de repli,
 * ni section orpheline dans le sous-nav).
 */
class OrganisationPageTest extends TestCase
{
    use RefreshDatabase;

    private function page(): Page
    {
        return Page::query()->where('slug', 'organisation')->firstOrFail();
    }

    /**
     * Vide une colonne traduisible dans les deux langues.
     */
    private function clearTranslation(string $field, mixed $empty = ''): void
    {
        $page = $this->page();
        $page->setTranslation($field, 'fr', $empty);
        $page->setTranslation($field, 'en', $empty);
        $page->save();
    }

    private function clearEditorialContent(): void
    {
        foreach (['body', 'vision', 'mission'] as $field) {
            $this->clearTranslation($field);
        }

        foreach (['timeline', 'recognitions', 'zones'] as $field) {
            $this->clearTranslation($field, []);
        }

        TeamMember::query()->delete();
    }

    public function test_la_page_rend_le_contenu_de_reference_en_francais(): void
    {
        $response = $this->get('/fr/organisation')->assertOk();

        // Présentation : titre, paragraphes et liste viennent de la colonne body.
        $response->assertSee('Une organisation née du besoin de reconstruire');
        $response->assertSee("Après une dizaine d'années de conflits armés");
        $response->assertSee('Impulser la résilience dans les communautés bénéficiaires');
        $response->assertSee('Bâtir avec les communautés des stratégies de stabilité');

        // Cartes Vision / Mission.
        $response->assertSee('Vision');
        $response->assertSee('Mission');
        $response->assertSee('Renouer le lien entre le développement technologique');

        // Historique, reconnaissances et zones.
        $response->assertSee('2013');
        $response->assertSee('Certificat de dépôt');
        $response->assertSee('Une organisation enregistrée et reconnue par les autorités judiciaires');
        $response->assertSee('Treize zones réparties entre le Sud-Kivu et le Nord-Kivu');

        // Carte d'identité : date de création depuis config/oaat.php.
        $response->assertSee('Création');
        $response->assertSee('10 mai 1995');
    }

    public function test_la_page_rend_le_contenu_de_reference_en_anglais(): void
    {
        $response = $this->get('/en/organisation')->assertOk();

        $response->assertSee('An organisation born from the need to rebuild');
        $response->assertSee('Reconnect technological development');
        $response->assertSee('Official recognition');
        $response->assertSee('Thirteen areas spread across South Kivu and North Kivu');
        $response->assertSee('Founded');
        $response->assertSee('10 May 1995');
    }

    public function test_aucun_texte_editorial_ne_subsiste_quand_les_colonnes_sont_vides(): void
    {
        $this->clearEditorialContent();

        $response = $this->get('/fr/organisation')->assertOk();

        // Aucun texte de repli codé en dur ne doit réapparaître.
        $response->assertDontSee('Roger Manema Cirhahingirwa');
        $response->assertDontSee('besoin de reconstruire');
        $response->assertDontSee('Renouer le lien entre le développement technologique');
        $response->assertDontSee('Une organisation enregistrée et reconnue');
        $response->assertDontSee('Treize zones réparties');

        // Les sections vides n'existent plus, ni dans le corps ni dans le sous-nav.
        $response->assertDontSee('href="#presentation"', false);
        $response->assertDontSee('href="#mission"', false);
        $response->assertDontSee('href="#histoire"', false);
        $response->assertDontSee('href="#fondateur"', false);
        $response->assertDontSee('href="#reconnaissance"', false);
        $response->assertDontSee('href="#zones"', false);
    }

    public function test_le_fondateur_affiche_les_donnees_du_membre_marque_fondateur(): void
    {
        TeamMember::create([
            'name' => 'Ir MANEMA CIRHAHINGIRWA Roger',
            'role' => ['fr' => 'Représentant national', 'en' => 'National Representative'],
            'bio' => ['fr' => 'Fondateur de l’organisation le 10 mai 1995.', 'en' => 'Founder of the organisation on 10 May 1995.'],
            'quote' => ['fr' => 'Ce n’est pas normal qu’il y ait toujours des gens pour demander.', 'en' => 'It is not normal that there are always people asking.'],
            'is_founder' => true,
        ]);

        $response = $this->get('/fr/organisation')->assertOk();

        $response->assertSee('Ir MANEMA CIRHAHINGIRWA Roger');
        $response->assertSee('Représentant national');
        $response->assertSee('Fondateur de l’organisation le 10 mai 1995.', false);
        $response->assertSee('Ce n’est pas normal qu’il y ait toujours des gens pour demander.', false);
    }

    public function test_sans_fondateur_la_section_et_son_lien_disparaissent(): void
    {
        TeamMember::query()->delete();

        $response = $this->get('/fr/organisation')->assertOk();

        $response->assertDontSee('href="#fondateur"', false);
        $response->assertDontSee('id="fondateur"', false);
        $response->assertDontSee('Contacter le fondateur');
    }

    public function test_une_section_videe_disparait_avec_son_entree_de_sous_navigation(): void
    {
        $this->clearTranslation('zones', []);

        $response = $this->get('/fr/organisation')->assertOk();

        $response->assertDontSee('href="#zones"', false);
        $response->assertDontSee('id="zones"', false);
        // Les autres sections restent en place.
        $response->assertSee('href="#histoire"', false);
    }

    public function test_la_carte_d_identite_est_alimentee_par_les_parametres_du_site(): void
    {
        Setting::create([
            'organisation_name' => ['fr' => 'OAAT', 'en' => 'OAAT'],
            'email' => 'contact@oaat.test',
            'phones' => ['+243 000 000 000'],
            'addresses' => [
                'fr' => ['Siège social : Nyangezi, Groupement de Karhongo', 'Bureau : Bukavu, Ibanda'],
                'en' => ['Head office : Nyangezi, Karhongo Grouping', 'Office : Bukavu, Ibanda'],
            ],
        ]);

        $fr = $this->get('/fr/organisation')->assertOk();
        $fr->assertSee('Siège social');
        $fr->assertSee('Nyangezi, Groupement de Karhongo');
        $fr->assertSee('Bureau');
        $fr->assertSee("Zone d'action");

        $en = $this->get('/en/organisation')->assertOk();
        $en->assertSee('Head office');
        $en->assertSee('Nyangezi, Karhongo Grouping');
    }

    public function test_les_cartes_vision_et_mission_viennent_des_colonnes_cms(): void
    {
        $page = $this->page();
        $page->setTranslation('vision', 'fr', '<p>Vision personnalisée.</p>');
        $page->setTranslation('mission', 'fr', '<p>Mission personnalisée.</p>');
        $page->save();

        $response = $this->get('/fr/organisation')->assertOk();

        $response->assertSee('Vision personnalisée.');
        $response->assertSee('Mission personnalisée.');
        $response->assertDontSee('Renouer le lien entre le développement technologique');

        // Cartes vidées : la section et son entrée de sous-nav disparaissent.
        $this->clearTranslation('vision');
        $this->clearTranslation('mission');

        $empty = $this->get('/fr/organisation')->assertOk();

        $empty->assertDontSee('href="#mission"', false);
        $empty->assertDontSee('id="mission"', false);
    }

    public function test_le_hero_ne_repete_pas_le_titre_de_la_presentation(): void
    {
        $html = $this->get('/fr/organisation')->assertOk()->getContent();

        // Le titre de la présentation est un <h2> du contenu riche : il ne doit
        // apparaître qu'une fois (le sous-titre du hero reprend le 1er paragraphe).
        $this->assertSame(1, substr_count($html, 'Une organisation née du besoin de reconstruire'));
        $this->assertStringContainsString('L\'OAAT est une organisation sans but lucratif', $html);
    }

    public function test_la_description_seo_part_du_premier_paragraphe_et_non_du_titre(): void
    {
        $page = $this->page();

        $this->assertStringStartsWith('L\'OAAT est une organisation sans but lucratif', $page->seoDescription('fr'));
        $this->assertStringNotContainsString('reconstruire', $page->seoDescription('fr'));
    }
}
