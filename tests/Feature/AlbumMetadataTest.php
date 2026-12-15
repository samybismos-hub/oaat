<?php

namespace Tests\Feature;

use App\Filament\Resources\Albums\AlbumResource;
use App\Filament\Resources\Albums\Pages\EditAlbum;
use App\Filament\Resources\Albums\RelationManagers\PhotosRelationManager;
use App\Models\Album;
use App\Models\Domain;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AlbumMetadataTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /**
     * Un vrai PNG d'1×1 px : les conversions Spatie (thumb/card, non-queued)
     * sont générées à l'ajout de chaque média, et un contenu factice déclenche
     * une erreur du pilote GD. On passe donc une image réelle (comme
     * AlbumResourceTest).
     */
    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    }

    private function makeAlbum(): Album
    {
        return Album::create([
            'title' => ['fr' => 'Album de test', 'en' => 'Test album'],
            'slug' => 'album-de-test',
        ]);
    }

    public function test_l_onglet_ecrit_les_metadonnees_sans_effacer_les_cles_techniques(): void
    {
        Storage::fake('public');

        $album = $this->makeAlbum();

        $media = $album->addMediaFromString($this->png())
            ->usingFileName('photo-1.jpg')
            ->withCustomProperties([
                'w' => 1600,
                'h' => 1200,
                'ori' => 'landscape',
                'title_fr' => 'Ancien titre',
            ])
            ->toMediaCollection('photos');

        Livewire::test(PhotosRelationManager::class, [
            'ownerRecord' => $album,
            'pageClass' => EditAlbum::class,
        ])
            ->assertOk()
            ->callTableAction(EditAction::class, $media, data: [
                'custom_properties' => ['title_fr' => 'Nouveau titre'],
            ])
            ->assertHasNoTableActionErrors();

        $media->refresh();

        $this->assertSame('Nouveau titre', $media->custom_properties['title_fr']);

        // Les clés techniques posées au téléversement doivent survivre à
        // l'enregistrement des métadonnées (fusion défensive de l'action).
        $this->assertSame(1600, $media->custom_properties['w']);
        $this->assertSame(1200, $media->custom_properties['h']);
        $this->assertSame('landscape', $media->custom_properties['ori']);
    }

    public function test_l_onglet_enregistre_toutes_les_cles_du_contrat_avec_leurs_types(): void
    {
        Storage::fake('public');

        $album = $this->makeAlbum();

        Domain::create([
            'name' => ['fr' => 'Eau & assainissement', 'en' => 'Water & sanitation'],
            'slug' => 'eau',
            'position' => 1,
        ]);

        $media = $album->addMediaFromString($this->png())
            ->usingFileName('photo-1.jpg')
            ->withCustomProperties(['w' => 1600, 'h' => 1200, 'ori' => 'landscape'])
            ->toMediaCollection('photos');

        Livewire::test(PhotosRelationManager::class, [
            'ownerRecord' => $album,
            'pageClass' => EditAlbum::class,
        ])
            ->callTableAction(EditAction::class, $media, data: [
                'custom_properties' => [
                    'title_fr' => 'Puits de Karhale',
                    'title_en' => 'Karhale well',
                    'year' => '2024',
                    'lieu' => 'karhale',
                    'cat' => 'eau',
                    'th' => 'eau',
                    'par' => ['avsi', 'fao'],
                    'col' => ['ecoles-2024'],
                    'use' => ['rapport', 'site'],
                    'tags' => [
                        ['fr' => 'puits', 'en' => 'well'],
                        ['fr' => 'eau', 'en' => 'water'],
                    ],
                    'src' => 'https://exemple.test/article',
                    'source_fr' => 'OAAT',
                    'source_en' => 'OAAT',
                ],
            ])
            ->assertHasNoTableActionErrors();

        $props = $media->refresh()->custom_properties;

        $this->assertSame('Puits de Karhale', $props['title_fr']);
        $this->assertSame('Karhale well', $props['title_en']);
        // TextInput::numeric() applique un NumberStateCast : l'année est
        // stockée en entier (le présentateur la relit via (string)).
        $this->assertSame(2024, $props['year']);
        $this->assertSame('karhale', $props['lieu']);
        $this->assertSame('eau', $props['cat']);
        $this->assertSame('eau', $props['th']);
        $this->assertSame(['avsi', 'fao'], $props['par']);
        $this->assertSame(['ecoles-2024'], $props['col']);
        $this->assertSame(['rapport', 'site'], $props['use']);
        // MySQL réordonne les clés des objets JSON (ici « en » avant « fr ») :
        // on vérifie donc les valeurs par clé, jamais l'ordre.
        $this->assertCount(2, $props['tags']);
        $this->assertSame('puits', $props['tags'][0]['fr']);
        $this->assertSame('well', $props['tags'][0]['en']);
        $this->assertSame('eau', $props['tags'][1]['fr']);
        $this->assertSame('water', $props['tags'][1]['en']);
        $this->assertSame('https://exemple.test/article', $props['src']);

        // Les libellés d'onglet suivent le domaine choisi (D6) : le champ
        // « Catégorie » les renseigne automatiquement.
        $this->assertSame('Eau & assainissement', $props['cat_label_fr']);
        $this->assertSame('Water & sanitation', $props['cat_label_en']);

        // Les valeurs techniques du téléversement survivent.
        $this->assertSame(1600, $props['w']);
        $this->assertSame(1200, $props['h']);
        $this->assertSame('landscape', $props['ori']);
    }

    public function test_la_categorie_general_est_proposee_et_renseigne_ses_libelles(): void
    {
        Storage::fake('public');

        $album = $this->makeAlbum();

        $media = $album->addMediaFromString($this->png())
            ->usingFileName('photo-1.jpg')
            ->toMediaCollection('photos');

        Livewire::test(PhotosRelationManager::class, [
            'ownerRecord' => $album,
            'pageClass' => EditAlbum::class,
        ])
            ->callTableAction(EditAction::class, $media, data: [
                'custom_properties' => ['cat' => 'general'],
            ])
            ->assertHasNoTableActionErrors();

        $props = $media->refresh()->custom_properties;

        $this->assertSame('general', $props['cat']);
        $this->assertSame('Général', $props['cat_label_fr']);
        $this->assertSame('General', $props['cat_label_en']);
    }

    public function test_l_onglet_metadonnees_est_declare_sur_la_ressource_album(): void
    {
        $this->assertContains(PhotosRelationManager::class, AlbumResource::getRelations());
    }

    public function test_l_onglet_liste_les_photos_avec_leur_reference_publique(): void
    {
        Storage::fake('public');

        $album = $this->makeAlbum();

        $media = $album->addMediaFromString($this->png())
            ->usingFileName('photo-1.jpg')
            ->toMediaCollection('photos');

        Livewire::test(PhotosRelationManager::class, [
            'ownerRecord' => $album,
            'pageClass' => EditAlbum::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$media])
            ->assertTableColumnStateSet(
                'reference',
                'OAAT-'.str_pad((string) $media->id, 4, '0', STR_PAD_LEFT),
                $media,
            )
            ->assertTableColumnStateSet('metadata', 'À compléter', $media);
    }
}
