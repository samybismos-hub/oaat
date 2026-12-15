<?php

namespace App\Filament\Resources\Albums\Schemas;

use App\Models\Domain;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Les métadonnées d'une photo d'album : la colonne JSON `media.custom_properties`
 * lue par la galerie publique (AlbumMediaPresenter, contrat §3.3 de
 * Implémentation_Album.md).
 *
 * Chaque champ porte un chemin d'état préfixé `custom_properties.` : Filament
 * reconstruit alors un tableau imbriqué à l'enregistrement, que la colonne JSON
 * du média absorbe telle quelle.
 *
 * ATTENTION : Filament remplace la colonne JSON ENTIÈRE par ce que le formulaire
 * connaît. Toute clé écrite ailleurs (aujourd'hui `w`/`h`/`ori` au téléversement)
 * doit donc soit figurer ici (en lecture seule), soit être réinjectée par la
 * fusion défensive de l'action « Modifier » du gestionnaire de relations.
 *
 * Convention calquée sur AlbumForm / ProjectForm : `components()` + `configure()`.
 */
class MediaMetadataForm
{
    /**
     * Les champs de métadonnées d'une photo, réutilisables dans une action
     * « Modifier » (modale) comme dans un formulaire de page.
     *
     * @return array<int, Section>
     */
    public static function components(): array
    {
        return [
            // 1. Ce que la photo montre, et où / quand.
            Section::make('Identité de la photo')
                ->description('Ces informations remplacent, dans la galerie, le titre et l\'année de l\'album.')
                ->columns(2)
                ->schema([
                    TextInput::make('custom_properties.title_fr')
                        ->label('Titre de la photo (FR)')
                        ->maxLength(180)
                        ->helperText('Laisser vide : la galerie affiche le titre de l\'album.'),

                    TextInput::make('custom_properties.title_en')
                        ->label('Photo title (EN)')
                        ->maxLength(180)
                        ->helperText('Vide = titre FR.'),

                    TextInput::make('custom_properties.year')
                        ->label('Année')
                        ->numeric()
                        ->maxLength(4)
                        ->placeholder('2024')
                        ->helperText('AAAA (ex. : 2024). Vide = année de début du projet.'),

                    TextInput::make('custom_properties.lieu')
                        ->label('Lieu (code)')
                        ->maxLength(60)
                        ->placeholder('karhale')
                        ->helperText('Code court de la facette « Lieu » (ex. : karhale).'),
                ]),

            // 2. Comment la photo se range dans le catalogue public.
            Section::make('Classement dans le catalogue')
                ->description('Alimente les onglets et les facettes de la page Galerie.')
                ->columns(2)
                ->schema([
                    Select::make('custom_properties.cat')
                        ->label('Catégorie (onglets du catalogue)')
                        ->options(fn (): array => self::domainOptions())
                        ->searchable()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            // Les libellés d'onglet suivent le domaine choisi : la
                            // vue les lit dans cat_label_fr / cat_label_en (§3.3).
                            $set('custom_properties.cat_label_fr', self::categoryLabel($state, 'fr'));
                            $set('custom_properties.cat_label_en', self::categoryLabel($state, 'en'));
                        })
                        ->helperText('Onglet sous lequel la photo apparaît. « Général » si aucun domaine ne convient.'),

                    Select::make('custom_properties.th')
                        ->label('Thème (facette)')
                        ->options(fn (): array => self::domainOptions())
                        ->searchable()
                        ->native(false)
                        ->helperText('Thème principal, utilisé par la facette « Thème ».'),

                    // Renseignés automatiquement à partir du domaine choisi : ils
                    // évitent un libellé d'onglet vide côté vue (D6).
                    Hidden::make('custom_properties.cat_label_fr'),
                    Hidden::make('custom_properties.cat_label_en'),
                ]),

            // 3. Les facettes libres (listes de codes).
            Section::make('Facettes libres')
                ->description('Un code par puce. Ces codes alimentent les facettes correspondantes de la galerie.')
                ->columns(3)
                ->schema([
                    TagsInput::make('custom_properties.par')
                        ->label('Partenaires (codes)')
                        ->helperText('Ex. : avsi, fao.'),

                    TagsInput::make('custom_properties.col')
                        ->label('Collections')
                        ->helperText('Séries thématiques (ex. : ecoles-2024).'),

                    TagsInput::make('custom_properties.use')
                        ->label('Usages')
                        ->helperText('Ex. : rapport, site, reseaux.'),
                ]),

            // 4. Les mots-clés bilingues (recherche plein texte + puces de la visionneuse).
            Section::make('Mots-clés')
                ->description('Recherchables dans la galerie et affichés sous la photo dans la visionneuse.')
                ->schema([
                    Repeater::make('custom_properties.tags')
                        ->label('Mots-clés')
                        ->schema([
                            TextInput::make('fr')
                                ->label('Français')
                                ->maxLength(60),

                            TextInput::make('en')
                                ->label('English')
                                ->maxLength(60),
                        ])
                        ->columns(2)
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('Ajouter un mot-clé')
                        ->columnSpanFull()
                        ->helperText('Un mot-clé par ligne, dans les deux langues.'),
                ]),

            // 5. D'où vient la photo, et à qui la créditer.
            Section::make('Source & crédit')
                ->description('Affichés dans la visionneuse (« voir la source » et mention de crédit).')
                ->columns(2)
                ->schema([
                    TextInput::make('custom_properties.src')
                        ->label('Source (URL)')
                        ->url()
                        ->maxLength(255)
                        ->columnSpanFull()
                        ->helperText('Page d\'origine de la photo (article, rapport).'),

                    TextInput::make('custom_properties.source_fr')
                        ->label('Crédit (FR)')
                        ->maxLength(120)
                        ->placeholder('ex. : OAAT'),

                    TextInput::make('custom_properties.source_en')
                        ->label('Credit (EN)')
                        ->maxLength(120)
                        ->placeholder('e.g. OAAT')
                        ->helperText('Vide = crédit FR.'),
                ]),

            // 6. Les valeurs techniques, figées au téléversement.
            Section::make('Technique (renseigné automatiquement)')
                ->description('Renseigné au téléversement : la visionneuse réserve la place de l\'image avant son chargement.')
                ->columns(3)
                ->schema([
                    TextInput::make('custom_properties.w')
                        ->label('Largeur (px)')
                        ->numeric()
                        ->disabled()
                        ->dehydrated(),

                    TextInput::make('custom_properties.h')
                        ->label('Hauteur (px)')
                        ->numeric()
                        ->disabled()
                        ->dehydrated(),

                    TextInput::make('custom_properties.ori')
                        ->label('Orientation')
                        ->disabled()
                        ->dehydrated()
                        ->helperText('landscape ou portrait.'),
                ]),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }

    /**
     * Les choix de catégorie / thème : les domaines du site (slug → nom FR),
     * plus le repli « general » du présentateur (D6).
     *
     * @return array<string, string>
     */
    public static function domainOptions(): array
    {
        $options = Domain::query()
            ->orderBy('position')
            ->get()
            ->mapWithKeys(fn (Domain $domain): array => [$domain->slug => $domain->getTranslation('name', 'fr')])
            ->all();

        // Le « + » conserve « general » même si un domaine portait ce slug.
        return ['general' => 'Général (aucun domaine)'] + $options;
    }

    /**
     * Le libellé d'onglet d'une catégorie, dans la langue demandée : le nom du
     * domaine si le slug correspond, « Général »/« General » pour le repli,
     * sinon le slug brut (mêmes règles que AlbumMediaPresenter).
     */
    private static function categoryLabel(?string $slug, string $locale): string
    {
        if (blank($slug)) {
            return '';
        }

        $label = Domain::query()
            ->where('slug', $slug)
            ->first()
            ?->getTranslation('name', $locale);

        if (filled($label)) {
            return $label;
        }

        if ($slug === 'general') {
            return $locale === 'en' ? 'General' : 'Général';
        }

        return $slug;
    }
}
