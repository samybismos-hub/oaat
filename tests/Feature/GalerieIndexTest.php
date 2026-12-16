<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Album;
use App\Models\Domain;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

/**
 * Page publique « Galerie » — lot D du programme Implémentation_Album.md §6.D.
 *
 * Ces tests verrouillent le contrat DOM (§3.1 figure, §3.2 hooks) que consomme
 * `public/js/oaat.js` §23 : sans eux, une évolution du présentateur, du
 * contrôleur ou d'un partial peut casser silencieusement le catalogue, les
 * facettes ou la visionneuse — sans qu'aucune page ne renvoie d'erreur.
 *
 * Hors-ligne : les images sont générées par GD dans
 * `storage/framework/testing/galerie/` (jamais `addMediaFromUrl`) et le disque
 * `public` est simulé, si bien qu'aucun test ne dépend du réseau ni ne salit
 * le stockage réel.
 */
class GalerieIndexTest extends TestCase
{
    use RefreshDatabase;

    private Album $albumProjet;

    private Album $albumGeneral;

    /**
     * Les trois photos de test, indexées par scénario.
     *
     * @var array<string, Media>
     */
    private array $photos = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $domain = Domain::create([
            'slug' => 'eau',
            'name' => ['fr' => 'Eau et assainissement', 'en' => 'Water and sanitation'],
            'position' => 1,
        ]);

        $project = Project::create([
            'domain_id' => $domain->id,
            'title' => [
                'fr' => 'Adduction d eau de Karhale',
                'en' => 'Karhale water supply',
            ],
            'slug' => 'adduction-eau-karhale',
            'status' => ProjectStatus::Completed,
            'start_date' => '2021-03-01',
            'published_at' => '2021-06-01 00:00:00',
        ]);

        $this->albumProjet = Album::create([
            'slug' => 'chantier-karhale',
            'title' => ['fr' => 'Chantier de Karhale', 'en' => 'Karhale site'],
            'project_id' => $project->id,
        ]);

        $this->albumGeneral = Album::create([
            'slug' => 'vie-de-l-organisation',
            'title' => ['fr' => 'Vie de l organisation', 'en' => 'Life of the organisation'],
        ]);

        // 1. Photo entièrement décrite : c'est elle qui doit porter les 21 attributs.
        $this->photos['complet'] = $this->addPhoto($this->albumProjet, 'paysage-1600x1200.jpg', 1600, 1200, [
            'title_fr' => 'Pose de la conduite a Karhale',
            'title_en' => 'Pipe laying in Karhale',
            'year' => 2021,
            'lieu' => 'karhale',
            'cat' => 'eau',
            'cat_label_fr' => 'Eau et assainissement',
            'cat_label_en' => 'Water and sanitation',
            'th' => 'eau',
            'src' => 'https://example.org/reportage',
            'source_fr' => 'Credit OAAT',
            'source_en' => 'OAAT credit',
            'par' => ['unicef', 'fao'],
            'col' => ['adductions'],
            'use' => ['site', 'rapport'],
            'tags' => [
                ['fr' => 'conduite', 'en' => 'pipe'],
                ['fr' => 'eau', 'en' => 'water'],
            ],
        ]);

        // 2. Photo portrait peu décrite : catégorie, thème, projet et année
        //    doivent être hérités du projet (§3.3, replis du présentateur).
        $this->photos['portrait'] = $this->addPhoto($this->albumProjet, 'portrait-1200x1600.jpg', 1200, 1600, [
            'title_fr' => 'Reservoir de Karhale',
            'title_en' => 'Karhale tank',
        ]);

        // 3. Photo « nue » : exactement ce que produit un téléversement depuis
        //    l'administration (AlbumForm ne pose que w/h/ori) — témoin des replis.
        $this->photos['minimal'] = $this->addPhoto($this->albumGeneral, 'portrait-1200x1600.jpg', 1200, 1600);
    }

    /**
     * Ajoute un média réel (image GD locale) sur le disque simulé.
     *
     * `w`/`h`/`ori` sont toujours posées : c'est le comportement de
     * `AlbumForm::customProperties()` au téléversement (§6.F).
     *
     * @param  array<string, mixed>  $props  clés du §3.3 (hors w/h/ori)
     */
    private function addPhoto(Album $album, string $file, int $width, int $height, array $props = []): Media
    {
        return $album->addMedia($this->fixture($file, $width, $height))
            ->preservingOriginal()
            ->usingFileName($file)
            ->withCustomProperties($props + [
                'w' => $width,
                'h' => $height,
                'ori' => $width >= $height ? 'landscape' : 'portrait',
            ])
            ->toMediaCollection('photos');
    }

    /**
     * Chemin d'une image de test générée par GD (générée une seule fois, puis
     * réutilisée d'un test à l'autre : le rendu reste rapide et hors-ligne).
     */
    private function fixture(string $file, int $width, int $height): string
    {
        $directory = storage_path('framework/testing/galerie');
        $path = $directory.DIRECTORY_SEPARATOR.$file;

        if (! is_file($path)) {
            File::ensureDirectoryExists($directory);

            $canvas = imagecreatetruecolor($width, $height);

            imagefilledrectangle($canvas, 0, 0, $width, $height, imagecolorallocate($canvas, 23, 80, 143));
            imagejpeg($canvas, $path, 80);
            imagedestroy($canvas);
        }

        return $path;
    }

    /**
     * Balise ouvrante exacte d'une figure du catalogue (contrat §3.1).
     */
    private function figureTag(string $html, Media $media): string
    {
        $id = (int) $media->id;

        $this->assertMatchesRegularExpression(
            '/<figure id="g'.$id.'"/',
            $html,
            "La figure #g{$id} doit être rendue dans #gr.",
        );

        preg_match('/<figure id="g'.$id.'"[^>]*>/', $html, $matches);

        return $matches[0];
    }

    public function test_la_galerie_repond_en_francais_et_en_anglais(): void
    {
        $fr = $this->get('/fr/galerie')->assertOk();

        $fr->assertSee('lang="fr"', false);
        $fr->assertSee('Lancer le diaporama', false);
        $fr->assertSee('Rechercher une image, un lieu, un partenaire', false);
        $fr->assertDontSee('Start slideshow', false);

        $en = $this->get('/en/galerie')->assertOk();

        $en->assertSee('lang="en"', false);
        $en->assertSee('Start slideshow', false);
        $en->assertSee('Search an image, a place, a partner', false);
        $en->assertDontSee('Lancer le diaporama', false);
    }

    public function test_tous_les_hooks_dom_du_contrat_sont_presents(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();

        $ids = [
            // Héro + bandeau collections
            'top', 'sl0', 'hlp', 'cs',
            // Barre d'outils
            'tabs', 'fbtn', 'fn', 'q', 'rc', 'dens', 'so',
            // Facettes + années
            'fb', 'fclose', 'fbk', 'y0', 'y1', 'y0t', 'y1t', 'yr', 'fclr',
            // Chips
            'chips', 'chy', 'chq', 'cclr',
            // Grille + pagination
            'gr', 'em', 'pg2', 'more', 'snt',
            // Sélection
            'tray', 'tn', 'tl', 'tall', 'tinv', 'tcp', 'tclr', 'treq',
            // Aide clavier
            'help', 'hx',
            // Visionneuse
            'vw', 'vbar', 'vcn', 'vzi', 'vzo', 'vz0', 'vsl', 'vfs', 'vii', 'vx',
            'vst', 'vi', 'vp', 'vn', 'vpr', 'vfl', 'vin', 'vcat', 'vt',
            'vs', 'vd', 'vc', 'vsh', 'vq', 'vsim', 'vsrc', 'vsrt',
            // Divers (page + layout)
            'cpi', 'pg', 'up', 'ts',
        ];

        foreach (range(1, 10) as $n) {
            $ids[] = 'vm'.$n;
        }

        foreach ($ids as $id) {
            $this->assertSame(
                1,
                substr_count($html, 'id="'.$id.'"'),
                "Le hook #{$id} doit être présent exactement une fois (§3.2).",
            );
        }

        // Hooks sans identifiant, sélectionnés par classe dans §23.
        $this->assertSame(3, substr_count($html, '<figure '), 'Une <figure class="ph"> par photo (§3.1).');

        foreach ([
            'class="ph', 'class="open', 'class="sel', 'class="meta', 'class="tb', 'class="vb',
            'class="cc', 'class="chip', 'class="fs', 'class="vtg', 'class="dec', 'class="yb', 'class="emc',
        ] as $hook) {
            $this->assertStringContainsString($hook, $html, "Le hook {$hook} est requis par §23.");
        }

        // Facettes servies par le contrôleur (seules celles qui ont des valeurs).
        foreach (['th', 'lieu', 'ori'] as $facet) {
            $this->assertStringContainsString('data-f="'.$facet.'"', $html);
        }

        // #em doit être masqué dès qu'il y a des médias (sinon « Aucun média… »
        // s'affiche par-dessus la grille).
        $this->assertMatchesRegularExpression('/<div id="em" class="hidden /', $html);

        // Aucun identifiant ne doit être rendu deux fois dans la galerie : un
        // doublon ferait pointer `$('#…')` de §23 sur le mauvais élément (le
        // HTML devient invalide). Cas réels corrigés : #fn (footer) et #so
        // (réseaux sociaux du footer) — d'où ce garde-fou générique.
        $debut = strpos($html, 'id="top"');
        $fin = strpos($html, '<footer');
        $galerie = (string) substr($html, (int) $debut, (int) $fin - (int) $debut);

        preg_match_all('/\sid="([^"]+)"/', $galerie, $ids2);
        $doublons = array_keys(array_filter(array_count_values($ids2[1]), static fn (int $n): bool => $n > 1));

        $this->assertSame([], $doublons, 'Identifiants rendus plusieurs fois : '.implode(', ', $doublons));
    }

    public function test_une_figure_complete_sert_les_vingt_et_un_attributs_du_contrat(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();
        $media = $this->photos['complet'];
        $tag = $this->figureTag($html, $media);

        $ref = 'OAAT-'.str_pad((string) $media->id, 4, '0', STR_PAD_LEFT);

        // 20 attributs à valeur connue (le 21e, data-q, est vérifié ensuite).
        $attendu = [
            'data-id' => (string) $media->id,
            'data-y' => '2021',
            'data-w' => '1600',
            'data-h' => '1200',
            'data-cat' => 'eau',
            'data-th' => 'eau',
            'data-lieu' => 'karhale',
            'data-ori' => 'landscape',
            'data-par' => 'unicef|fao',
            'data-col' => 'adductions chantier-karhale',
            'data-use' => 'site rapport',
            'data-tf' => 'Pose de la conduite a Karhale',
            'data-te' => 'Pipe laying in Karhale',
            'data-pfr' => 'Adduction d eau de Karhale',
            'data-pen' => 'Karhale water supply',
            'data-src' => 'https://example.org/reportage',
            'data-sfr' => 'Credit OAAT',
            'data-sen' => 'OAAT credit',
            'data-tags' => 'conduite~pipe|eau~water',
            'data-dl' => $ref.'.jpg',
        ];

        $this->assertCount(20, $attendu);

        foreach ($attendu as $attribut => $valeur) {
            $this->assertStringContainsString(
                $attribut.'="'.$valeur.'"',
                $tag,
                "Attribut {$attribut} du contrat §3.1 absent ou incohérent.",
            );
        }

        // 21e attribut : la chaîne de recherche normalisée (D8), même
        // normalisation que `nz()` de §23.1 (translittérée, minuscules).
        preg_match('/data-q="([^"]*)"/', $tag, $q);
        $this->assertNotEmpty($q[1] ?? '', 'data-q est requis par la recherche plein texte (§23.1).');
        $this->assertSame(mb_strtolower($q[1]), $q[1], 'data-q doit être en minuscules.');
        $this->assertDoesNotMatchRegularExpression('/[^\x20-\x7E]/', $q[1], 'data-q doit être translittéré (sans accent).');
        $this->assertStringContainsString(mb_strtolower($ref), $q[1], 'La référence doit être cherchable (minuscules, cf. D8).');
        $this->assertStringContainsString('karhale', $q[1]);
        $this->assertStringContainsString('unicef', $q[1]);
        $this->assertStringContainsString('conduite', $q[1]);
    }

    public function test_la_figure_expose_ouverture_selection_et_metadonnees(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();
        $media = $this->photos['complet'];

        preg_match('/<figure id="g'.$media->id.'".*?<\/figure>/s', $html, $block);
        $this->assertNotEmpty($block[0] ?? '', 'La figure doit être fermée par </figure>.');

        // Enfants obligatoires (§3.1) : .open (visionneuse), .sel (panier), .meta (vue liste).
        foreach (['class="open', 'class="sel', 'class="meta'] as $child) {
            $this->assertStringContainsString($child, $block[0], "La figure doit contenir {$child}.");
        }

        // Réserve de place + alternative textuelle de l'image.
        $this->assertStringContainsString('width="1600"', $block[0]);
        $this->assertStringContainsString('height="1200"', $block[0]);
        $this->assertStringContainsString('alt="Pose de la conduite a Karhale"', $block[0]);
        $this->assertStringContainsString('loading="lazy"', $block[0]);

        // Le bouton de sélection démarre non pressé (§23.5 pilote aria-pressed).
        $this->assertStringContainsString('aria-pressed="false"', $block[0]);
    }

    public function test_aucun_onglet_ni_facette_sans_libelle_et_aucun_data_en(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();

        // D6 : « Tout » est le seul onglet sans code (état initial de §23.4).
        $this->assertSame(1, substr_count($html, 'data-c=""'), 'Seul l\'onglet « Tout » porte data-c="" (D6).');

        preg_match_all('/<button type="button" data-c="([^"]+)"[^>]*>(.*?)<\/button>/s', $html, $tabs, PREG_SET_ORDER);
        $this->assertNotEmpty($tabs, 'Au moins un onglet de catégorie doit être rendu.');

        foreach ($tabs as $tab) {
            $libelle = trim(preg_replace('/\s+/', ' ', strip_tags($tab[2])) ?? '');
            $this->assertNotSame('', $libelle, "L'onglet « {$tab[1]} » doit avoir un libellé (D6).");
        }

        // Facettes : une case par valeur, aucune valeur vide.
        preg_match_all('/<input type="checkbox"[^>]*>/', $html, $boxes);
        $this->assertNotEmpty($boxes[0]);

        foreach ($boxes[0] as $box) {
            $this->assertMatchesRegularExpression('/value="[^"]+"/', $box, 'Une facette sans valeur produirait une puce vide.');
            $this->assertMatchesRegularExpression('/data-f="(th|lieu|ori)"/', $box);
        }

        // Aucune chip sans valeur, aucun libellé bilingue résiduel dans le HTML.
        $this->assertStringNotContainsString('data-v=""', $html);
        $this->assertStringNotContainsString('data-en=', $html);
    }

    public function test_les_collections_derivent_de_l_album_et_portent_son_titre(): void
    {
        // D13 : un téléversement ne pose que w/h/ori ; la photo doit malgré tout
        // apparaître dans la collection de son album, sans quoi le bandeau #cs
        // (et le filtre .cc[data-col]) resteraient inertes.
        $fr = $this->get('/fr/galerie')->assertOk()->getContent();

        $this->assertStringContainsString('id="cs"', $fr);
        $this->assertStringContainsString('data-col="chantier-karhale"', $fr);
        $this->assertStringContainsString('data-col="vie-de-l-organisation"', $fr);
        // Collection saisie à la main (clé `col`) : conservée telle quelle.
        $this->assertStringContainsString('data-col="adductions"', $fr);

        // Anti-régression (bug du 15/12/2026) : les trois enfants d'une carte .cc
        // sont en position absolue — sans hauteur explicite le bouton s'effondre
        // à 0 px et `overflow-hidden` le rend invisible alors que le HTML est bon.
        preg_match_all('/<button type="button" data-col="[^"]*"[^>]*class="([^"]*)"/', $fr, $cartes);
        $this->assertNotEmpty($cartes[1], 'Le bandeau doit contenir au moins une carte .cc.');

        foreach ($cartes[1] as $classes) {
            $this->assertMatchesRegularExpression(
                '/\bh-\d+/',
                $classes,
                'Chaque carte .cc doit définir une hauteur (sinon elle est clippée à 0 px).',
            );
        }

        // Libellés pour la visionneuse (#vm6) : sans eux, §23.1 afficherait le slug.
        $this->assertStringContainsString('data-lfr="Chantier de Karhale"', $fr);

        preg_match('/<button type="button" data-col="chantier-karhale"[^>]*>(.*?)<\/button>/s', $fr, $m);
        $libelle = trim(preg_replace('/\s+/', ' ', strip_tags($m[1] ?? '')) ?? '');

        $this->assertStringContainsString('Chantier de Karhale', $libelle, 'Le libellé d\'une collection-album est le titre de l\'album.');
        $this->assertStringContainsString('2 médias', $libelle, 'La collection compte les photos de l\'album.');

        $en = $this->get('/en/galerie')->assertOk()->getContent();
        preg_match('/<button type="button" data-col="chantier-karhale"[^>]*>(.*?)<\/button>/s', $en, $mEn);
        $libelleEn = trim(preg_replace('/\s+/', ' ', strip_tags($mEn[1] ?? '')) ?? '');

        $this->assertStringContainsString('Karhale site', $libelleEn, 'Le libellé de collection suit la locale.');
        $this->assertStringContainsString('2 media', $libelleEn);
    }

    public function test_une_photo_sans_metadonnees_utilise_les_replis_du_contrat(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();
        $tag = $this->figureTag($html, $this->photos['minimal']);

        // §3.3 : titre, catégorie et collection retombent sur l'album.
        $this->assertStringContainsString('data-tf="Vie de l organisation"', $tag);
        $this->assertStringContainsString('data-te="Life of the organisation"', $tag);
        $this->assertStringContainsString('data-cat="general"', $tag);
        $this->assertStringContainsString('data-col="vie-de-l-organisation"', $tag);

        // Dimensions et orientation viennent du téléversement, pas des métadonnées.
        $this->assertStringContainsString('data-w="1200"', $tag);
        $this->assertStringContainsString('data-h="1600"', $tag);
        $this->assertStringContainsString('data-ori="portrait"', $tag);

        // Clés vides : `data-lieu` présent mais vide, `data-y` omis (l'attribut
        // est facultatif côté §23.1 : `+(d.y||0)||null`).
        $this->assertStringContainsString('data-lieu=""', $tag);
        $this->assertStringNotContainsString('data-y=', $tag);
    }

    public function test_une_photo_peu_decrite_herite_du_projet_et_de_son_domaine(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();
        $tag = $this->figureTag($html, $this->photos['portrait']);

        $this->assertStringContainsString('data-tf="Reservoir de Karhale"', $tag);
        $this->assertStringContainsString('data-y="2021"', $tag);
        $this->assertStringContainsString('data-cat="eau"', $tag);
        $this->assertStringContainsString('data-th="eau"', $tag);
        $this->assertStringContainsString('data-pfr="Adduction d eau de Karhale"', $tag);
        $this->assertStringContainsString('data-pen="Karhale water supply"', $tag);
        $this->assertStringContainsString('data-par=""', $tag);

        // L'onglet porte le libellé du domaine (cat_label dérivé, jamais vide).
        $this->assertStringContainsString('Eau et assainissement', $html);
    }

    public function test_les_demandes_pointent_vers_la_page_contact_sans_mailto(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();

        $attendu = route('contact', ['locale' => 'fr', 'objet' => 'i']);

        preg_match('/<a id="vq" href="([^"]*)"/', $html, $vq);
        preg_match('/<a id="treq" href="([^"]*)"/', $html, $treq);

        $this->assertSame($attendu, html_entity_decode($vq[1] ?? ''), '#vq doit pointer vers la page contact (D10).');
        $this->assertSame($attendu, html_entity_decode($treq[1] ?? ''), '#treq doit pointer vers la page contact (D10).');

        // Le périmètre vérifié est la galerie (du héro au footer) : le bloc
        // « Coordonnées » du footer, lui, publie légitimement une adresse mailto.
        $debut = strpos($html, 'id="top"');
        $fin = strpos($html, '<footer');

        $this->assertIsInt($debut);
        $this->assertIsInt($fin);

        $galerie = substr($html, (int) $debut, (int) $fin - (int) $debut);

        $this->assertStringNotContainsString('mailto:', $galerie, 'Aucun envoi d\'e-mail dans la galerie (D10).');
        $this->assertStringNotContainsString('data-mailto', $html);
    }

    public function test_la_visionneuse_recoit_une_vignette_par_photo_et_les_mots_cles_francais(): void
    {
        $html = $this->get('/fr/galerie')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'class="fs '), 'Une vignette .fs par photo (§23.9).');

        preg_match_all('/<button type="button" class="fs [^"]*"\s*data-id="(\d+)"/', $html, $fs);
        $rendus = array_map('intval', $fs[1] ?? []);
        sort($rendus);

        $attendus = array_map(static fn (Media $m): int => (int) $m->id, array_values($this->photos));
        sort($attendus);

        $this->assertSame($attendus, $rendus, 'Le filmstrip liste toutes les photos, par data-id.');

        // D11 : vignettes différées (la visionneuse est masquée au chargement)
        // et alt traduit — §23.9 ne lit que .fs[data-id].
        preg_match_all('/<img src="[^"]*" alt="([^"]*)" loading="lazy"/', $html, $vignettes);
        $this->assertCount(3, $vignettes[1] ?? []);

        foreach ($vignettes[1] as $alt) {
            $this->assertNotSame('', trim($alt), 'Toute vignette du filmstrip doit porter un alt.');
        }

        // D9 : data-tg porte le FR exact de data-tags (jamais l'anglais, jamais un slug).
        $this->assertStringContainsString('data-tg="conduite"', $html);
        $this->assertStringContainsString('data-tg="eau"', $html);
        $this->assertStringNotContainsString('data-tg="pipe"', $html);
        $this->assertStringNotContainsString('data-tg="water"', $html);
    }
}
