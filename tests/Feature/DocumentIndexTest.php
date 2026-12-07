<?php

namespace Tests\Feature;

use App\Enums\DocumentTheme;
use App\Enums\DocumentType;
use App\Models\Document;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Vérifie le backend de la page publique « Documents »
 * (DocumentController@index), dont la vue est pages.documents-index.
 *
 * Deux niveaux :
 *   1. Rendu réel (assertOk) — la vue et ses partials existent ;
 *   2. Capture des données via un mock de la factory de vue — on contrôle
 *      les catégories, les compteurs et le texte recherchable (data-q).
 */
class DocumentIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function fakeView(): View
    {
        return new class implements View
        {
            public function name(): string
            {
                return 'pages.documents-index';
            }

            public function with($key, $value = null): static
            {
                return $this;
            }

            public function getData(): array
            {
                return [];
            }

            public function render(?callable $callback = null): string
            {
                return '';
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function getIndex(string $query = ''): array
    {
        $captured = null;

        $this->mock(ViewFactory::class, function ($mock) use (&$captured) {
            $mock->shouldReceive('make')
                ->with('pages.documents-index', Mockery::capture($captured), Mockery::any())
                ->andReturn($this->fakeView());

            $mock->shouldReceive('share')->andReturnNull();
        });

        $this->get('/fr/documents' . $query)->assertOk();

        $this->assertIsArray($captured, "La vue n'a pas reçu de données.");

        return $captured;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeDocument(array $attributes = []): Document
    {
        return Document::create(array_merge([
            'title' => [
                'fr' => 'Présentation de l\'OAAT',
                'en' => 'Presentation of OAAT',
            ],
            'type' => DocumentType::Report,
            'theme' => DocumentTheme::Institution,
            'published_at' => '2026-01-15 09:00:00',
        ], $attributes));
    }

    public function test_la_page_documents_repond_en_francais_et_en_anglais(): void
    {
        $this->makeDocument();

        $fr = $this->get('/fr/documents')->assertOk()->getContent();
        $en = $this->get('/en/documents')->assertOk()->getContent();

        // Contrat DOM des partials (JS §29) : ids, data-* et valeurs dynamiques.
        foreach ([
            'id="dl"', 'data-view="grid"', 'data-ps="9"',
            'id="tt"', 'class="doc ', 'data-type="rapport"', 'data-theme="inst"',
            'id="q"', 'id="th"', 'id="so"', 'id="em"', 'id="dpg"',
        ] as $needle) {
            $this->assertStringContainsString($needle, $fr, "Jeton DOM absent en FR : {$needle}");
        }

        // Libellés localisés (thèmes dynamiques via DocumentTheme).
        $this->assertStringContainsString('Tous les thèmes', $fr);
        $this->assertStringContainsString('All themes', $en);
    }

    public function test_le_controleur_prepare_les_categories_de_l_enum_avec_leurs_compteurs(): void
    {
        // Deux rapports publiés + un brouillon (exclu du scope published()).
        $this->makeDocument();
        $this->makeDocument([
            'title' => ['fr' => 'Rapport annuel 2025', 'en' => 'Annual report 2025'],
        ]);
        $this->makeDocument([
            'title' => ['fr' => 'Étude à venir', 'en' => 'Upcoming study'],
            'type' => DocumentType::Study,
            'published_at' => null,
        ]);

        $data = $this->getIndex();

        // Autant de catégories que de cas de l'enum.
        $this->assertCount(count(DocumentType::cases()), $data['categories']);

        // Chaque entrée expose value / label / labelEn / count.
        $rapport = collect($data['categories'])->firstWhere('value', DocumentType::Report->value);
        $this->assertSame(2, $rapport['count']);
        $this->assertSame("Rapport d'activité ou d'évaluation", $rapport['label']);
        $this->assertSame('Activity or evaluation report', $rapport['labelEn']);

        // Une catégorie sans document publié reste à zéro (jamais absente).
        $etude = collect($data['categories'])->firstWhere('value', DocumentType::Study->value);
        $this->assertSame(0, $etude['count']);
    }

    public function test_les_compteurs_globaux_ne_comptent_que_les_documents_publies(): void
    {
        $this->makeDocument(['published_at' => '2024-06-01 08:00:00']);
        $this->makeDocument([
            'title' => ['fr' => 'Rapport 2026', 'en' => 'Report 2026'],
            'published_at' => '2026-03-01 08:00:00',
        ]);
        $this->makeDocument([
            'title' => ['fr' => 'Brouillon', 'en' => 'Draft'],
            'published_at' => null,
        ]);

        $data = $this->getIndex();

        $this->assertSame(2, $data['compteurs']['total']);
        $this->assertSame(2, $data['compteurs']['years']);
        $this->assertSame(2024, $data['compteurs']['annee_debut']);
        $this->assertSame(2026, $data['compteurs']['annee_fin']);
    }

    public function test_le_texte_recherchable_agrege_le_titre_bilingue_et_le_type(): void
    {
        $this->makeDocument([
            'title' => ['fr' => 'Catalogue des projets', 'en' => 'Catalogue of projects'],
            'type' => DocumentType::Study,
        ]);

        $data = $this->getIndex();

        $doc = $data['documents']->first();
        $this->assertStringContainsString('catalogue des projets', $doc->searchableText);
        $this->assertStringContainsString('catalogue of projects', $doc->searchableText);
        $this->assertStringContainsString('etude ou catalogue de projets', $doc->searchableText);
    }

    public function test_les_informations_de_fichier_sont_preparees_pour_la_vue(): void
    {
        $this->makeDocument();

        $data = $this->getIndex();

        $doc = $data['documents']->first();
        // Aucun fichier téléversé → valeurs de repli (jamais null).
        $this->assertSame('', $doc->file_url);
        $this->assertSame('', $doc->file_name);
        $this->assertSame(0, $doc->file_size);
        $this->assertSame('pdf', $doc->file_extension);
        $this->assertSame(2026, $doc->display_year);
    }

    public function test_la_page_fournit_les_variables_attendues_par_la_vue(): void
    {
        $this->makeDocument();

        $data = $this->getIndex();

        foreach (['locale', 'settings', 'page', 'documents', 'categories', 'themes', 'compteurs', 'years'] as $key) {
            $this->assertArrayHasKey($key, $data, "La variable \${$key} est absente.");
        }

        $this->assertSame('fr', $data['locale']);
    }

    public function test_le_controleur_prepare_les_themes_avec_leurs_compteurs(): void
    {
        $this->makeDocument(['theme' => DocumentTheme::Institution]);
        $this->makeDocument([
            'title' => ['fr' => 'Identification nationale', 'en' => 'National identification'],
            'theme' => DocumentTheme::Compliance,
        ]);

        $data = $this->getIndex();

        $this->assertCount(count(DocumentTheme::cases()), $data['themes']);

        $inst = collect($data['themes'])->firstWhere('value', DocumentTheme::Institution->value);
        $this->assertSame(1, $inst['count']);
        $this->assertSame('Institution', $inst['label']);

        $conf = collect($data['themes'])->firstWhere('value', DocumentTheme::Compliance->value);
        $this->assertSame(1, $conf['count']);
        $this->assertSame('Legal and tax compliance', $conf['labelEn']);

        // Un thème sans document publié reste à zéro (jamais absent).
        $droits = collect($data['themes'])->firstWhere('value', DocumentTheme::Rights->value);
        $this->assertSame(0, $droits['count']);
    }

    public function test_la_nature_et_le_theme_alimentent_les_attributs_de_la_carte(): void
    {
        $this->makeDocument([
            'type' => DocumentType::Study,
            'theme' => DocumentTheme::Compliance,
        ]);

        $data = $this->getIndex();
        $doc = $data['documents']->first();

        $this->assertSame('etude', $doc->typeValue);
        $this->assertSame('conf', $doc->themeValue);
        $this->assertSame('Étude ou catalogue de projets', $doc->typeLabel);
        $this->assertSame('Conformité légale et fiscale', $doc->themeLabel);

        // Le thème entre dans le texte recherchable (normalisé, sans accent).
        $this->assertStringContainsString('conformite legale et fiscale', $doc->searchableText);

        // data-title : titre normalisé sans accent.
        $this->assertSame("presentation de l'oaat", $doc->titleSlug);
    }

    /**
     * Le moteur côté client (oaat.js §29) ne peut pas être exécuté par PHPUnit :
     * on verrouille donc son contrat — le bloc §29 existe et s'appuie sur les
     * sélecteurs servis par les partials (filtres, tri, pagination, vue, lien #dN).
     */
    public function test_le_script_public_contient_le_moteur_de_filtrage_des_documents(): void
    {
        $js = file_get_contents(public_path('js/oaat.js'));

        $this->assertNotFalse($js, 'public/js/oaat.js est introuvable.');
        $this->assertStringContainsString('/* 29 Page documents', $js);

        // Sélecteurs du contrat DOM (Partial _documents_filters / _documents_feed).
        foreach (['#dl', '#tt .tb', 'article.doc', '#dpg', '#dpr', '#dpp', '#dpx', '#em', '.cp', 'oaat-docview'] as $needle) {
            $this->assertStringContainsString($needle, $js, "Le JS §29 ne référence pas : {$needle}");
        }

        // Pagination dynamique (PATTERNS §19.3) : la taille de page vient du DOM.
        $this->assertStringContainsString('+dLST.dataset.ps', $js);

        // Copie du lien direct : le fragment #dN n'est pas le #N générique du §18.
        $this->assertStringContainsString("'#d'+b.dataset.id", $js);

        // Lien direct #dN (chargement + hashchange).
        $this->assertStringContainsString('/^#d(\\d+)$/', $js);
        $this->assertStringContainsString("addEventListener('hashchange'", $js);
    }
}
