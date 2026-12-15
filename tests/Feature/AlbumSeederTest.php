<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Album;
use App\Models\AlbumMediaPresenter;
use App\Models\Domain;
use App\Models\Project;
use Database\Seeders\AlbumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

/**
 * Jeu de démonstration de la galerie (AlbumSeeder — lot C, §6.C).
 *
 * Le seeder n'est pas qu'un confort : sans lui, la page publique n'a aucune
 * `figure.ph`, le JS §23 ne s'active pas et les facettes restent vides. Ces
 * tests vérifient donc trois choses : le volume créé, la conformité des clés
 * du §3.3 (relues par AlbumMediaPresenter) et l'idempotence du seed.
 */
class AlbumSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        // Le seeder rattache un album au projet « ponts Kasandjala ». On crée ce
        // projet à la main plutôt que de semer tout ProjectSeeder (une centaine
        // de projets, pour un seul réellement nécessaire ici).
        $domain = Domain::create([
            'slug' => 'logistique',
            'name' => ['fr' => 'Logistique', 'en' => 'Logistics'],
            'position' => 1,
        ]);

        Project::create([
            'domain_id' => $domain->id,
            'title' => [
                'fr' => 'Construction des ponts KASANDJALA I et II à Sebele',
                'en' => 'Construction of the KASANDJALA I and II bridges in Sebele',
            ],
            'slug' => 'ponts-kasandjala-i-et-ii',
            'status' => ProjectStatus::Completed,
            'start_date' => '2007-01-01',
            'published_at' => '2007-05-01 00:00:00',
        ]);

        $this->seed(AlbumSeeder::class);
    }

    public function test_le_seeder_cree_trois_albums_dont_un_rattache_a_un_projet(): void
    {
        $this->assertSame(3, Album::count());

        $general = Album::where('slug', 'album-de-demonstration')->firstOrFail();
        $this->assertSame('Vie de l’organisation', $general->getTranslation('title', 'fr'));
        $this->assertNull($general->project_id);

        $chantier = Album::where('slug', 'chantier-ponts-kasandjala')->firstOrFail();
        $this->assertNotNull($chantier->project_id, 'L’album « chantier » doit être rattaché au projet.');
        $this->assertSame('Kasandjala I and II bridges site', $chantier->getTranslation('title', 'en'));
    }

    public function test_douze_photos_sont_semees_avec_leurs_fichiers_et_conversions(): void
    {
        $this->assertSame(12, Media::count());
        $this->assertSame(12, Album::withCount('media')->get()->sum('media_count'));

        $premier = Album::where('slug', 'album-de-demonstration')->firstOrFail()->getMedia('photos')->first();

        $this->assertSame('photos', $premier->collection_name);
        Storage::disk('public')->assertExists($premier->getPathRelativeToRoot());
        Storage::disk('public')->assertExists($premier->getPathRelativeToRoot('thumb'));
        Storage::disk('public')->assertExists($premier->getPathRelativeToRoot('card'));
    }

    public function test_les_metadonnees_alimentent_le_hash_de_la_galerie(): void
    {
        $album = Album::where('slug', 'chantier-ponts-kasandjala')->firstOrFail()->load('project.domain');

        $hash = AlbumMediaPresenter::toHash($album->getMedia('photos')->first(), $album, 'fr');

        $this->assertSame('Pose du tablier du pont Kasandjala I', $hash['tf']);
        $this->assertSame('Deck laying, Kasandjala I bridge', $hash['te']);
        $this->assertSame('logistique', $hash['cat']);
        $this->assertSame('Logistique', $hash['catLabel']);
        $this->assertSame('2007', $hash['y']);
        $this->assertSame('sebele', $hash['lieu']);
        $this->assertSame(1600, $hash['w']);
        $this->assertSame(1200, $hash['h']);
        $this->assertSame('landscape', $hash['ori']);
        $this->assertMatchesRegularExpression('/^OAAT-\d{4}\.jpg$/', $hash['dl']);
        $this->assertContains('pont', array_column($hash['tags'], 'fr'));
        // La recherche plein texte est normalisée (sans accent, en minuscules).
        $this->assertStringContainsString('kasandjala', $hash['q']);
        $this->assertNotSame('', $hash['sfr'], 'Le crédit (source_fr) doit être renseigné.');
    }

    public function test_une_photo_portrait_annonce_son_orientation(): void
    {
        $album = Album::where('slug', 'chantier-ponts-kasandjala')->firstOrFail()->load('project.domain');

        $portrait = AlbumMediaPresenter::toHash($album->getMedia('photos')->values()[1], $album, 'fr');

        $this->assertSame(1200, $portrait['w']);
        $this->assertSame(1600, $portrait['h']);
        $this->assertSame('portrait', $portrait['ori']);
    }

    public function test_une_photo_sans_metadonnees_retombe_sur_le_projet(): void
    {
        $album = Album::where('slug', 'chantier-ponts-kasandjala')->firstOrFail()->load('project.domain');

        // Dernière photo de l'album : aucune clé saisie (témoin des replis §3.3).
        $hash = AlbumMediaPresenter::toHash($album->getMedia('photos')->last(), $album, 'fr');

        $this->assertSame('Chantier des ponts Kasandjala I et II', $hash['tf']);
        $this->assertSame('logistique', $hash['cat']);
        $this->assertSame('Logistique', $hash['catLabel']);
        $this->assertSame('2007', $hash['y']);
        $this->assertSame('', $hash['lieu']);
    }

    public function test_le_seeder_est_idempotent(): void
    {
        $this->seed(AlbumSeeder::class);

        $this->assertSame(3, Album::count());
        $this->assertSame(12, Media::count());
    }

    public function test_la_page_galerie_rend_les_douze_vignettes(): void
    {
        $response = $this->get('/fr/galerie')->assertOk();

        $this->assertSame(12, substr_count($response->getContent(), 'class="ph'), 'La galerie doit rendre 12 figures.');
        $this->assertMatchesRegularExpression('/data-dl="OAAT-\d{4}\.jpg"/', $response->getContent());
    }
}
