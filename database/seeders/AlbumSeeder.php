<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\Project;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Jeu de démonstration de la galerie : 3 albums et 12 photos décrites.
 *
 * Objectif : débloquer la démonstration de la page « Galerie » — sans photo,
 * le JS §23 reste inerte et les facettes n'ont rien à filtrer (dette D5,
 * cf. Implémentation_Album.md §6.C).
 *
 * Les photos portent les clés du contrat §3.3 dans `media.custom_properties`.
 * Le complément est calculé, jamais stocké : `ref` (OAAT-xxxx), `q` (recherche
 * normalisée), `card`/`thumb` (URLs) et `dl` (nom de téléchargement) sont
 * produits par AlbumMediaPresenter.
 *
 * Images : générées à la volée par GD (aucun appel réseau), en mélangeant les
 * orientations 1600×1200 et 1200×1600, puis conservées dans
 * `storage/app/demo-galerie/` pour être réutilisées d'un seed à l'autre. Ce
 * sont des visuels de démonstration, destinés à être remplacés par les vraies
 * photos téléversées depuis l'administration.
 *
 * Idempotence : les albums sont posés par `updateOrCreate` sur leur slug (rien
 * n'est dupliqué), et les photos ne sont semées que si la table `media` est
 * vide. Le test porte donc sur `Media::count()` — et non sur `Album::count()`,
 * qui est déjà supérieur à 0 sur les bases existantes.
 */
class AlbumSeeder extends Seeder
{
    /**
     * Dossier des images sources (hors disque public : ce ne sont pas encore
     * des médias, seulement les fichiers d'entrée que Spatie va copier).
     */
    private const DEMO_DIRECTORY = 'app/demo-galerie';

    /**
     * Crédit par défaut des visuels (clés `source_*` du contrat §3.3).
     *
     * @var array<string, string>
     */
    private const DEFAULT_CREDIT = [
        'source_fr' => '© OAAT — visuel de démonstration',
        'source_en' => '© OAAT — demonstration image',
    ];

    /**
     * Teintes de fond (RVB) des images générées : deux teintes par image,
     * interpolées verticalement pour obtenir un dégradé lisible en vignette.
     *
     * @var array<int, array{int, int, int}>
     */
    private const PALETTE = [
        [21, 74, 66],     // vert profond
        [196, 137, 43],   // ocre
        [32, 96, 128],    // bleu lac
        [120, 62, 44],    // terre
        [58, 92, 52],     // feuille
        [147, 91, 128],   // prune
    ];

    public function run(): void
    {
        $definitions = $this->definitions();

        /** @var array<string, Album> $albums */
        $albums = [];

        foreach ($definitions as $definition) {
            $albums[$definition['slug']] = Album::updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'title' => $definition['title'],
                    'project_id' => $this->projectId($definition['project']),
                ],
            );
        }

        if (Media::count() > 0) {
            $this->command?->info('AlbumSeeder : la table « media » contient déjà des photos, rien à semer.');

            return;
        }

        if (! function_exists('imagecreatetruecolor')) {
            $this->command?->warn('AlbumSeeder : l’extension GD est absente, photos de démonstration ignorées.');

            return;
        }

        foreach ($definitions as $definition) {
            $this->seedPhotos($albums[$definition['slug']], $definition['photos']);
        }
    }

    /**
     * Ajoute les photos d'un album, dans l'ordre de la définition.
     *
     * @param  array<int, array{file: string, w: int, h: int, props: array<string, mixed>}>  $photos
     */
    private function seedPhotos(Album $album, array $photos): void
    {
        foreach ($photos as $photo) {
            $path = $this->demoImagePath($photo['file'], $photo['w'], $photo['h']);

            if ($path === null) {
                $this->command?->warn("AlbumSeeder : image « {$photo['file']} » indisponible, photo ignorée.");

                continue;
            }

            // `withCustomProperties()` avant `toMediaCollection()` : Spatie pose
            // les propriétés au moment de la création du média (§3.3). Les
            // dimensions et l'orientation sont connues ici (elles ont servi à
            // générer l'image) : elles sont donc stockées avec les autres clés.
            $properties = array_merge(self::DEFAULT_CREDIT, $photo['props'], [
                'w' => $photo['w'],
                'h' => $photo['h'],
                'ori' => $photo['w'] >= $photo['h'] ? 'landscape' : 'portrait',
            ]);

            $album->addMedia($path)
                // Sans `preservingOriginal()`, Spatie déplace le fichier : les
                // images seraient régénérées à chaque seed (et le dossier de
                // démonstration resterait vide).
                ->preservingOriginal()
                ->usingFileName($photo['file'])
                ->withCustomProperties($properties)
                ->toMediaCollection('photos');
        }
    }

    /**
     * Identifiant du projet rattaché, ou null (album général ou projet absent).
     */
    private function projectId(?string $slug): ?int
    {
        if ($slug === null) {
            return null;
        }

        $id = Project::query()->where('slug', $slug)->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Chemin de l'image de démonstration, générée par GD si elle n'existe pas.
     *
     * Le contenu est volontairement simple (dégradé + disque + bandeau) : il
     * suffit à distinguer les vignettes et à occuper les ratios attendus. Le
     * nom du fichier sert de graine, si bien qu'une même image garde toujours
     * la même teinte d'un seed à l'autre.
     *
     * @return string|null null si GD est absent ou si l'écriture échoue
     */
    private function demoImagePath(string $file, int $width, int $height): ?string
    {
        $directory = storage_path(self::DEMO_DIRECTORY);
        $path = $directory.DIRECTORY_SEPARATOR.$file;

        if (is_file($path)) {
            return $path;
        }

        File::ensureDirectoryExists($directory);

        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            return null;
        }

        $seed = abs(crc32($file));
        $total = count(self::PALETTE);
        [$r1, $g1, $b1] = self::PALETTE[$seed % $total];
        [$r2, $g2, $b2] = self::PALETTE[($seed + 3) % $total];

        // Dégradé vertical : une ligne par pixel de hauteur.
        for ($y = 0; $y < $height; $y++) {
            $ratio = $height > 1 ? $y / ($height - 1) : 0.0;

            $line = imagecolorallocate(
                $canvas,
                (int) round($r1 + ($r2 - $r1) * $ratio),
                (int) round($g1 + ($g2 - $g1) * $ratio),
                (int) round($b1 + ($b2 - $b1) * $ratio),
            );

            imageline($canvas, 0, $y, $width, $y, $line);
        }

        // Deux formes simples : les vignettes restent distinguables entre elles.
        $halo = imagecolorallocatealpha($canvas, 255, 255, 255, 96);
        $diameter = (int) round($width * 0.42);
        imagefilledellipse(
            $canvas,
            (int) round($width * 0.72),
            (int) round($height * 0.30),
            $diameter,
            $diameter,
            $halo,
        );

        $shade = imagecolorallocatealpha($canvas, 0, 0, 0, 64);
        imagefilledrectangle($canvas, 0, (int) round($height * 0.78), $width, $height, $shade);

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagestring(
            $canvas,
            5,
            32,
            (int) round($height * 0.84),
            'OAAT - '.pathinfo($file, PATHINFO_FILENAME),
            $white,
        );

        $written = imagejpeg($canvas, $path, 82);
        imagedestroy($canvas);

        return $written && is_file($path) ? $path : null;
    }

    /**
     * Les trois albums de démonstration.
     *
     * @return array<int, array{slug: string, title: array{fr: string, en: string}, project: ?string, photos: array<int, array{file: string, w: int, h: int, props: array<string, mixed>}>}>
     */
    private function definitions(): array
    {
        return [
            $this->albumVieDeLOrganisation(),
            $this->albumEcolesKarhale(),
            $this->albumChantierPontsKasandjala(),
        ];
    }

    /**
     * Album général : la vie de l'organisation, toutes thématiques mêlées.
     *
     * Il réutilise le slug du tout premier seeder (où l'album était vide) : une
     * base existante n'hérite donc pas d'un album fantôme sans photo.
     *
     * @return array<string, mixed>
     */
    private function albumVieDeLOrganisation(): array
    {
        return [
            'slug' => 'album-de-demonstration',
            'title' => [
                'fr' => 'Vie de l’organisation',
                'en' => 'Life of the organisation',
            ],
            'project' => null,
            'photos' => [
                [
                    'file' => 'galerie-demo-01.jpg',
                    'w' => 1600,
                    'h' => 1200,
                    'props' => [
                        'title_fr' => 'Forage communautaire à Sebele',
                        'title_en' => 'Community borehole in Sebele',
                        'year' => 2008,
                        'lieu' => 'sebele',
                        'cat' => 'wash',
                        'cat_label_fr' => 'Eau, hygiène et assainissement',
                        'cat_label_en' => 'WASH',
                        'th' => 'wash',
                        'par' => ['unicef'],
                        'col' => ['forages'],
                        'use' => ['site', 'rapport'],
                        'tags' => [
                            ['fr' => 'forage', 'en' => 'borehole'],
                            ['fr' => 'eau potable', 'en' => 'drinking water'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-02.jpg',
                    'w' => 1200,
                    'h' => 1600,
                    'props' => [
                        'title_fr' => 'Latrines familiales à Sebele',
                        'title_en' => 'Household latrines in Sebele',
                        'year' => 2008,
                        'lieu' => 'sebele',
                        'cat' => 'wash',
                        'cat_label_fr' => 'Eau, hygiène et assainissement',
                        'cat_label_en' => 'WASH',
                        'th' => 'wash',
                        'par' => ['unicef', 'echo'],
                        'col' => ['forages'],
                        'use' => ['rapport'],
                        'tags' => [
                            ['fr' => 'latrines', 'en' => 'latrines'],
                            ['fr' => 'hygiène', 'en' => 'hygiene'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-03.jpg',
                    'w' => 1600,
                    'h' => 1200,
                    'props' => [
                        'title_fr' => 'Reboisement à Bukavu',
                        'title_en' => 'Reforestation in Bukavu',
                        'year' => 2019,
                        'lieu' => 'bukavu',
                        'cat' => 'environnement',
                        'cat_label_fr' => 'Environnement',
                        'cat_label_en' => 'Environment',
                        'th' => 'environnement',
                        'par' => ['nama-facility', 'ipbs'],
                        'col' => ['reboisement'],
                        'use' => ['site', 'reseaux'],
                        'tags' => [
                            ['fr' => 'reboisement', 'en' => 'reforestation'],
                            ['fr' => 'climat', 'en' => 'climate'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-04.jpg',
                    'w' => 1200,
                    'h' => 1600,
                    'props' => [
                        'title_fr' => 'Distribution de kits agricoles à Fizi',
                        'title_en' => 'Agricultural kits distribution in Fizi',
                        'year' => 2016,
                        'lieu' => 'fizi',
                        'cat' => 'securite-alimentaire',
                        'cat_label_fr' => 'Sécurité alimentaire',
                        'cat_label_en' => 'Food security',
                        'th' => 'securite-alimentaire',
                        'par' => ['fao', 'pam'],
                        'col' => ['kits-agricoles'],
                        'use' => ['rapport', 'reseaux'],
                        'tags' => [
                            ['fr' => 'semences', 'en' => 'seeds'],
                            ['fr' => 'agriculture', 'en' => 'farming'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Album thématique : éducation, formation professionnelle et genre.
     *
     * Aucun projet rattaché : les libellés d'onglet viennent donc de
     * `cat_label_fr`/`cat_label_en`, exactement comme les écrit l'onglet
     * « Métadonnées des photos » de l'administration.
     *
     * @return array<string, mixed>
     */
    private function albumEcolesKarhale(): array
    {
        return [
            'slug' => 'ecoles-et-formations-karhale',
            'title' => [
                'fr' => 'Écoles et formations à Karhale',
                'en' => 'Schools and training in Karhale',
            ],
            'project' => null,
            'photos' => [
                [
                    'file' => 'galerie-demo-05.jpg',
                    'w' => 1600,
                    'h' => 1200,
                    'props' => [
                        'title_fr' => 'Salle de classe à Karhale',
                        'title_en' => 'Classroom in Karhale',
                        'year' => 2021,
                        'lieu' => 'karhale',
                        'cat' => 'education',
                        'cat_label_fr' => 'Éducation',
                        'cat_label_en' => 'Education',
                        'th' => 'education',
                        'par' => ['beting', 'edap'],
                        'col' => ['ecoles-2021'],
                        'use' => ['site', 'rapport'],
                        'tags' => [
                            ['fr' => 'école', 'en' => 'school'],
                            ['fr' => 'élèves', 'en' => 'pupils'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-06.jpg',
                    'w' => 1200,
                    'h' => 1600,
                    'props' => [
                        'title_fr' => 'Remise de kits scolaires',
                        'title_en' => 'School kits distribution',
                        'year' => 2021,
                        'lieu' => 'karhale',
                        'cat' => 'education',
                        'cat_label_fr' => 'Éducation',
                        'cat_label_en' => 'Education',
                        'th' => 'education',
                        'par' => ['unicef', 'spes'],
                        'col' => ['ecoles-2021'],
                        'use' => ['rapport', 'reseaux'],
                        'tags' => [
                            ['fr' => 'kits scolaires', 'en' => 'school kits'],
                            ['fr' => 'élèves', 'en' => 'pupils'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-07.jpg',
                    'w' => 1600,
                    'h' => 1200,
                    'props' => [
                        'title_fr' => 'Atelier de coupe et couture',
                        'title_en' => 'Tailoring workshop',
                        'year' => 2022,
                        'lieu' => 'karhale',
                        'cat' => 'formation-professionnelle',
                        'cat_label_fr' => 'Formation professionnelle',
                        'cat_label_en' => 'Professional Training',
                        'th' => 'formation-professionnelle',
                        'par' => ['avsi'],
                        'col' => ['formations-2022'],
                        'use' => ['site'],
                        'tags' => [
                            ['fr' => 'couture', 'en' => 'sewing'],
                            ['fr' => 'formation', 'en' => 'training'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-08.jpg',
                    'w' => 1200,
                    'h' => 1600,
                    'props' => [
                        'title_fr' => 'Sensibilisation à l’égalité de genre',
                        'title_en' => 'Gender equality awareness',
                        'year' => 2022,
                        'lieu' => 'karhale',
                        'cat' => 'genre',
                        'cat_label_fr' => 'Genre',
                        'cat_label_en' => 'Gender',
                        'th' => 'genre',
                        'par' => ['hcr'],
                        'col' => ['formations-2022'],
                        'use' => ['rapport'],
                        'tags' => [
                            ['fr' => 'genre', 'en' => 'gender'],
                            ['fr' => 'femmes', 'en' => 'women'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Album rattaché à un projet : il démontre les onglets, les collections et
     * les replis du présentateur (catégorie, année et titres hérités du projet).
     *
     * La dernière photo n'a **aucune** métadonnée : elle sert de témoin des
     * replis projet/album du §3.3 — c'est aussi la ligne « À compléter » que
     * filtre l'onglet d'administration.
     *
     * @return array<string, mixed>
     */
    private function albumChantierPontsKasandjala(): array
    {
        return [
            'slug' => 'chantier-ponts-kasandjala',
            'title' => [
                'fr' => 'Chantier des ponts Kasandjala I et II',
                'en' => 'Kasandjala I and II bridges site',
            ],
            'project' => 'ponts-kasandjala-i-et-ii',
            'photos' => [
                [
                    'file' => 'galerie-demo-09.jpg',
                    'w' => 1600,
                    'h' => 1200,
                    'props' => [
                        'title_fr' => 'Pose du tablier du pont Kasandjala I',
                        'title_en' => 'Deck laying, Kasandjala I bridge',
                        'year' => 2007,
                        'lieu' => 'sebele',
                        'cat' => 'logistique',
                        'cat_label_fr' => 'Logistique',
                        'cat_label_en' => 'Logistics',
                        'th' => 'logistique',
                        'par' => ['pnud', 'comrc'],
                        'col' => ['ponts'],
                        'use' => ['rapport', 'site'],
                        'tags' => [
                            ['fr' => 'pont', 'en' => 'bridge'],
                            ['fr' => 'rivière', 'en' => 'river'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-10.jpg',
                    'w' => 1200,
                    'h' => 1600,
                    'props' => [
                        'title_fr' => 'Culée du pont Kasandjala II',
                        'title_en' => 'Abutment, Kasandjala II bridge',
                        'year' => 2007,
                        'lieu' => 'sebele',
                        'cat' => 'logistique',
                        'cat_label_fr' => 'Logistique',
                        'cat_label_en' => 'Logistics',
                        'th' => 'logistique',
                        'par' => ['pnud'],
                        'col' => ['ponts'],
                        'use' => ['site'],
                        'tags' => [
                            ['fr' => 'pont', 'en' => 'bridge'],
                            ['fr' => 'maçonnerie', 'en' => 'masonry'],
                        ],
                    ],
                ],
                [
                    'file' => 'galerie-demo-11.jpg',
                    'w' => 1600,
                    'h' => 1200,
                    'props' => [
                        'title_fr' => 'Route de desserte agricole à Fizi',
                        'title_en' => 'Farm access road in Fizi',
                        'year' => 2008,
                        'lieu' => 'fizi',
                        'cat' => 'logistique',
                        'cat_label_fr' => 'Logistique',
                        'cat_label_en' => 'Logistics',
                        'th' => 'logistique',
                        'par' => ['pnud', 'fao'],
                        'col' => ['ponts', 'routes'],
                        'use' => ['rapport', 'reseaux'],
                        'tags' => [
                            ['fr' => 'route', 'en' => 'road'],
                            ['fr' => 'dalot', 'en' => 'culvert'],
                        ],
                    ],
                ],
                [
                    // Témoin des replis : aucune clé. Le présentateur reprend le
                    // titre, la catégorie (« logistique ») et l'année du projet.
                    'file' => 'galerie-demo-12.jpg',
                    'w' => 1600,
                    'h' => 1200,
                    'props' => [],
                ],
            ],
        ];
    }
}
