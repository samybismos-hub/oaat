<?php

namespace Tests\Feature;

use App\Models\Actuality;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Page publique « Fiche actualité » (ActualiteController@show) — pages.actualites-show.
 *
 * La vue hérite de layouts.app (topbar, header, footer) et reproduit fidèlement
 * la maquette « DetailActu ». On rend la vraie vue : ce test attrape toute erreur
 * de compilation Blade ou de données invalides, et vérifie la logique préparée par
 * le contrôleur (article courant + bloc « À lire aussi »).
 */
class ActualityShowTest extends TestCase
{
    use RefreshDatabase;

    /**
     * La colonne slug est unique : chaque fiche construite reçoit son propre
     * identifiant, sans avoir à le répéter partout.
     */
    private int $compteur = 0;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeActuality(array $attributes = []): Actuality
    {
        return Actuality::create(array_merge([
            'slug' => 'actualite-de-test-'.(++$this->compteur),
            'title' => [
                'fr' => "L'OAAT au service des communautés de l'Est",
                'en' => 'OAAT serving communities in eastern DR Congo',
            ],
            'summary' => [
                'fr' => "Depuis 1995, l'OAAT aménage les territoires de l'Est de la RD Congo.",
                'en' => 'Since 1995, OAAT has been planning territories in eastern DR Congo.',
            ],
            'body' => [
                'fr' => "<p>Depuis sa création, l'OAAT travaille aux côtés des communautés.</p>",
                'en' => 'Since its creation, OAAT has been working alongside communities.',
            ],
            'category' => 'communique',
            'published_at' => now()->subDay(),
        ], $attributes));
    }

    public function test_la_fiche_actualite_rend_les_donnees_du_modele(): void
    {
        $this->makeActuality(['slug' => 'ouverture-des-travaux']);

        $this->get('/fr/actualites/ouverture-des-travaux')
            ->assertOk()
            ->assertSee("L'OAAT au service des communautés de l'Est")   // titre (h1 + fil d'Ariane)
            ->assertSee('aménage les territoires')                      // chapô (résumé)
            ->assertSee('travaille aux côtés des communautés')          // corps de l'article ($corps)
            ->assertSee('Communiqué')                                   // libellé de catégorie
            ->assertSee('Lecture : 1 min')                              // temps de lecture estimé
            ->assertSee('/fr/actualites');                              // fil d'Ariane → liste
    }

    public function test_la_fiche_actualite_est_bilingue(): void
    {
        $this->makeActuality(['slug' => 'bilingue']);

        $this->get('/en/actualites/bilingue')
            ->assertOk()
            ->assertSee('OAAT serving communities in eastern DR Congo')
            ->assertSee('planning territories')
            ->assertSee('Press release'); // libellé EN de la catégorie

        $this->get('/fr/actualites/bilingue')
            ->assertOk()
            ->assertSee('Communiqué');
    }

    public function test_le_bloc_a_lire_aussi_liste_les_trois_actualites_recentes_hors_article_courant(): void
    {
        $this->makeActuality(['slug' => 'article-courant', 'published_at' => now()->subDay()]);

        // 5 autres publiées, dates distinctes : les 3 plus récentes seulement.
        foreach (range(1, 5) as $i) {
            $this->makeActuality([
                'slug' => "autre-article-{$i}",
                'title' => ['fr' => "Autre article {$i}", 'en' => "Other article {$i}"],
                'published_at' => now()->subDays($i + 1),
            ]);
        }

        $response = $this->get('/fr/actualites/article-courant');

        $response->assertOk()
            ->assertSee('À lire aussi')
            ->assertSee('Autre article 1')
            ->assertSee('Autre article 2')
            ->assertSee('Autre article 3');

        $html = $response->getContent();

        // L'article courant n'apparaît jamais dans le bloc du bas (il peut toutefois
        // figurer dans le <link rel="canonical">, l'og:url ou le sélecteur de langue).
        $this->assertStringNotContainsString('actualites/article-courant" class="group', $html);
        // La limite de 3 écarte les articles les plus anciens.
        $this->assertStringNotContainsString('autre-article-4', $html);
        $this->assertStringNotContainsString('autre-article-5', $html);
    }

    public function test_le_bloc_a_lire_aussi_se_cache_sans_autre_publication(): void
    {
        $this->makeActuality(['slug' => 'seule-actualite-publiee']);

        $response = $this->get('/fr/actualites/seule-actualite-publiee');

        $response->assertOk();

        // Aucune autre publication : le bloc du bas s'efface complètement.
        $this->assertStringNotContainsString('À lire aussi', $response->getContent());
        $this->assertStringNotContainsString('t-more', $response->getContent());
    }

    public function test_un_slug_inexistant_renvoie_404(): void
    {
        $this->get('/fr/actualites/slug-inexistant')->assertNotFound();
    }

    /**
     * Les données structurées Schema.org doivent être du JSON valide : la clé
     * « @context » ne doit pas avoir été compilée comme une directive Blade.
     */
    public function test_les_donnees_structurees_sont_un_json_valide(): void
    {
        $this->makeActuality(['slug' => 'donnees-structurees']);

        $html = $this->get('/fr/actualites/donnees-structurees')->assertOk()->getContent();

        $this->assertStringContainsString('"@context":"https://schema.org"', $html);
        $this->assertStringContainsString('"@type":"NewsArticle"', $html);
        $this->assertStringNotContainsString('$__contextArgs', $html);
    }

    /**
     * La vue doit reprendre la structure de la maquette (images 16/9 et 4/3,
     * fil d'Ariane, encadré « À propos ») sans réécrire les attributs
     * d'origine. La section « lettre d'information » de la maquette était un
     * bloc HTML commenté portant une adresse e-mail en dur : elle a été
     * supprimée (PATTERNS §5), d'où l'assertion inverse ci-dessous.
     */
    public function test_la_vue_reprend_la_structure_de_la_maquette(): void
    {
        $this->makeActuality(['slug' => 'structure']);

        $response = $this->get('/fr/actualites/structure');

        $response->assertOk();

        $html = $response->getContent();

        $this->assertStringContainsString('aspect-[16/9]', $html);       // image principale
        $this->assertStringContainsString('id="t-about"', $html);        // encadré « À propos »
        $this->assertStringNotContainsString('aria-labelledby="t-nl"', $html);
        $this->assertStringNotContainsString('mailto:', $html);
        $this->assertStringContainsString('data-en="All news"', $html);  // data-en conservés (PATTERNS §19.4)
        $this->assertStringContainsString('Fil d’Ariane', $html);
    }

    public function test_la_legende_et_le_credit_photo_proviennent_de_l_administration(): void
    {
        $this->makeActuality([
            'slug' => 'photo-editoriale',
            'photo_caption' => ['fr' => 'Visite de terrain à Walungu.', 'en' => 'Field visit in Walungu.'],
            'photo_credit' => ['fr' => 'J. Kabila', 'en' => 'J. Kabila'],
        ]);

        $this->get('/fr/actualites/photo-editoriale')->assertOk()
            ->assertSee('Visite de terrain à Walungu.')
            ->assertSee('J. Kabila');
    }

    public function test_la_legende_et_le_credit_ont_un_repli_sans_donnee_editoriale(): void
    {
        $this->makeActuality(['slug' => 'photo-sans-donnees']);

        $this->get('/fr/actualites/photo-sans-donnees')->assertOk()
            ->assertSee('journée de rencontre avec les partenaires, Bukavu.');
    }

    public function test_l_encadre_a_propos_reprend_le_premier_paragraphe_de_la_page_organisation(): void
    {
        Page::updateOrCreate(['slug' => 'organisation'], [
            'title' => ['fr' => "L'Organisation", 'en' => 'The Organisation'],
            'body' => [
                'fr' => '<p>Texte institutionnel de la page Organisation.</p><h2>Mission</h2><p>Suite.</p>',
                'en' => '<p>Institutional text from the Organisation page.</p>',
            ],
        ]);
        $this->makeActuality(['slug' => 'avec-a-propos']);

        $this->get('/fr/actualites/avec-a-propos')->assertOk()
            ->assertSee('Texte institutionnel de la page Organisation.')
            ->assertDontSee('Mission'); // seul le premier paragraphe est repris
    }
}
