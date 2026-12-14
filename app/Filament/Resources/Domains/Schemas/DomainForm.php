<?php

namespace App\Filament\Resources\Domains\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DomainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // 1. Zone de contenu traduisible avec onglets FR / EN
                Tabs::make('Traductions')
                    ->tabs([
                        Tab::make('Français')
                            ->icon('heroicon-m-language')
                            ->schema([
                                TextInput::make('name.fr')
                                    ->label('Nom du domaine (FR)')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                        // Ne génère le slug que lors de la création pour ne pas casser les URLs existantes
                                        if ($operation === 'create' && filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    }),

                                Textarea::make('intro.fr')
                                    ->label('Résumé (FR)')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('Phrase d\'accroche courte (1-2 lignes) affichée sur la carte d\'accueil. Si vide, les activités principales sont utilisées en fallback.'),

                                RichEditor::make('body.fr')
                                    ->label('Notre action (FR)')
                                    ->columnSpanFull()
                                    ->helperText('Corps de la section « Notre action », au-dessus de la liste des interventions. Contenu enregistré en HTML (titres, gras, listes, liens).'),
    

                                Textarea::make('objectives.fr')
                                    ->label('Objectifs (FR)')
                                    ->rows(4)
                                    ->helperText('Objectifs stratégiques poursuivis par l\'OAAT dans ce secteur.'),

                                Textarea::make('activities.fr')
                                    ->label('Activités principales (FR)')
                                    ->rows(4)
                                    ->helperText('Exemples concrets d\'interventions réalisées sur le terrain.'),


                                Repeater::make('interventions.fr')
                                    ->label('Interventions (FR)')
                                    ->defaultItems(0)                       // pas de ligne vide fantôme
                                    ->simple(                               // → tableau JSON de texte, sans clé intermédiaire
                                        TextInput::make('intervention')
                                            ->label('Intervention')
                                            ->required()
                                            ->maxLength(255),
                                    )
                                    ->addActionLabel('Ajouter une intervention')
                                    ->reorderable()
                                    ->columnSpanFull()
                                    ->helperText('Une intervention par ligne. Elles s’affichent numérotées (01, 02, …) dans « Nos interventions ».'),

                            
                            ]),

                        Tab::make('English')
                            ->icon('heroicon-m-globe-alt')
                            ->schema([
                                TextInput::make('name.en')
                                    ->label('Domain Name (EN)')
                                    ->maxLength(255),

                                Textarea::make('intro.en')
                                    ->label('Summary (EN)')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('Short 1-2 line description displayed on the homepage card. If empty, the key activities are used as fallback.'),

                                RichEditor::make('body.en')
                                    ->label('Our work (EN)')
                                    ->columnSpanFull()
                                    ->helperText('Si vide, le contenu français sert de repli.'),


                                Textarea::make('objectives.en')
                                    ->label('Objectives (EN)')
                                    ->rows(4),

                                Textarea::make('activities.en')
                                    ->label('Key Activities (EN)')
                                    ->rows(4),


                                Repeater::make('interventions.en')
                                    ->label('Interventions (EN)')
                                    ->defaultItems(0)                       // pas de ligne vide fantôme
                                    ->simple(                               // → tableau JSON de texte, sans clé intermédiaire
                                        TextInput::make('intervention')
                                            ->label('Intervention')
                                            ->required()
                                            ->maxLength(255),
                                    )
                                    ->addActionLabel('Add an intervention')
                                    ->reorderable()
                                    ->columnSpanFull()
                                    ->helperText('One intervention per line. It is displayed with a number (01, 02, …) in « Our interventions ».'),
                            ]),
                    ])
                    ->columnSpanFull(),

                // 2. Paramètres techniques du domaine
                Section::make('Configuration & Affichage')
                    ->description('Paramètres d\'identification et de positionnement du domaine sur le site public.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('slug')
                            ->label('Identifiant URL (Slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Utilisé dans l\'URL du site (ex: /domaines/sante).'),

                        TextInput::make('icon')
                            ->label('Clé de l\'icône')
                            ->placeholder('ex: heart-pulse, book, leaf')
                            ->maxLength(100)
                            ->helperText('Identifiant d\'icône Lucide / FontAwesome affiché sur les cartes.'),

                        TextInput::make('position')
                            ->label('Ordre d\'affichage')
                            ->numeric()
                            ->default(1)
                            ->required()
                            ->helperText('Numéro d\'ordre (1 pour le premier affiché).'),
                    ]),

                Section::make('Référencement (SEO)')
                    ->description('Textes destinés à Google et aux aperçus de partage. S’ils sont vides, le nom du domaine et l’accroche sont utilisés automatiquement.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('meta_title.fr')->label('Titre SEO (FR)')->maxLength(70),
                        TextInput::make('meta_title.en')->label('SEO Title (EN)')->maxLength(70),
                        Textarea::make('meta_description.fr')->label('Description SEO (FR)')->rows(3)->maxLength(200),
                        Textarea::make('meta_description.en')->label('SEO Description (EN)')->rows(3)->maxLength(200),
                    ]),
            ]);
    }
}
