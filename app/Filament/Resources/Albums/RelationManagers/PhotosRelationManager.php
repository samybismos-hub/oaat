<?php

namespace App\Filament\Resources\Albums\RelationManagers;

use App\Filament\Resources\Albums\Schemas\MediaMetadataForm;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * L'onglet « Métadonnées des photos » d'une fiche album.
 *
 * Les photos se téléversent dans le formulaire de l'album (champ « Photos ») :
 * ce gestionnaire ne s'occupe que de la DONNÉE de chaque photo, c'est-à-dire de
 * la colonne JSON `media.custom_properties` lue par la galerie publique
 * (AlbumMediaPresenter, contrat §3.3 de Implémentation_Album.md).
 *
 * La relation est celle de Spatie (`Album::media()`) : on la filtre sur la seule
 * collection que la galerie consomme, `photos`.
 */
class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    protected static ?string $title = 'Métadonnées des photos';

    /**
     * La référence publique d'une photo (même calcul que la galerie : §3.3).
     */
    private static function reference(Media $record): string
    {
        return 'OAAT-'.str_pad((string) $record->id, 4, '0', STR_PAD_LEFT);
    }

    public function table(Table $table): Table
    {
        // Une seule requête pour tout le tableau : les libellés de catégorie
        // sont capturés dans les closures qui suivent (pas de N+1).
        $categoryLabels = MediaMetadataForm::domainOptions();

        return $table
            // La galerie publique ne lit que la collection « photos » : les
            // autres médias éventuels de l'album n'ont pas à apparaître ici.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('collection_name', 'photos'))
            ->columns([
                TextColumn::make('reference')
                    ->label('Réf.')
                    ->state(fn (Media $record): string => self::reference($record))
                    ->badge()
                    ->color('gray'),

                ImageColumn::make('preview')
                    ->label('Aperçu')
                    ->state(fn (Media $record): string => $record->getUrl('thumb'))
                    ->height(48)
                    ->width(64),

                TextColumn::make('title_fr')
                    ->label('Titre (FR)')
                    ->state(fn (Media $record): string => (string) $record->getCustomProperty('title_fr', ''))
                    ->placeholder('(titre de l\'album)')
                    ->weight('bold')
                    ->limit(60),

                TextColumn::make('cat')
                    ->label('Catégorie')
                    ->state(fn (Media $record): string => (string) $record->getCustomProperty('cat', ''))
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? ($categoryLabels[$state] ?? $state) : '')
                    ->placeholder('—')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('year')
                    ->label('Année')
                    ->state(fn (Media $record): string => (string) $record->getCustomProperty('year', ''))
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('metadata')
                    ->label('Métadonnées')
                    ->state(fn (Media $record): string => filled($record->getCustomProperty('title_fr')) ? 'Complètes' : 'À compléter')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Complètes' ? 'success' : 'warning'),

                TextColumn::make('file_name')
                    ->label('Fichier')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('order_column')
            ->filters([
                SelectFilter::make('cat')
                    ->label('Catégorie')
                    ->options($categoryLabels)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'])
                        ? $query->where('custom_properties->cat', $data['value'])
                        : $query),

                SelectFilter::make('year')
                    ->label('Année')
                    ->options(fn (): array => self::yearOptions())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'])
                        ? $query->where('custom_properties->year', $data['value'])
                        : $query),

                TernaryFilter::make('metadata')
                    ->label('Métadonnées')
                    ->placeholder('Toutes les photos')
                    ->trueLabel('À compléter')
                    ->falseLabel('Complètes')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where(fn (Builder $q): Builder => $q
                            ->whereNull('custom_properties->title_fr')
                            ->orWhere('custom_properties->title_fr', '')),
                        false: fn (Builder $query): Builder => $query
                            ->whereNotNull('custom_properties->title_fr')
                            ->where('custom_properties->title_fr', '!=', ''),
                    ),
            ])
            ->emptyStateHeading('Aucune photo dans cet album')
            ->emptyStateDescription('Téléversez d\'abord des photos dans « Photos de l\'album », ci-dessus, puis complétez ici leurs métadonnées.')
            ->recordActions([
                EditAction::make()
                    ->modalHeading(fn (Media $record): string => 'Métadonnées — '.self::reference($record))
                    ->modalWidth('4xl')
                    ->form(MediaMetadataForm::components())
                    ->using(function (array $data, Media $record): void {
                        // Filament remplace la colonne JSON entière : on
                        // réinjecte les clés existantes que le formulaire ne
                        // connaît pas (w/h/ori posés au téléversement, ou toute
                        // clé ajoutée ultérieurement), pour ne rien perdre.
                        $data['custom_properties'] = array_merge(
                            (array) $record->custom_properties,
                            is_array($data['custom_properties'] ?? null) ? $data['custom_properties'] : [],
                        );

                        $record->update($data);
                    }),

                DeleteAction::make()
                    ->label('Supprimer la photo')
                    ->modalHeading(fn (Media $record): string => 'Supprimer '.self::reference($record).' ?'),
            ]);
    }

    /**
     * Les années déjà renseignées sur les photos de la galerie, pour le filtre
     * « Année » (la clé vit dans la colonne JSON `custom_properties`).
     *
     * @return array<string, string>
     */
    private static function yearOptions(): array
    {
        return Media::query()
            ->where('collection_name', 'photos')
            ->whereNotNull('custom_properties->year')
            ->selectRaw("distinct json_unquote(json_extract(custom_properties, '$.year')) as year")
            ->orderByDesc('year')
            ->pluck('year')
            ->filter(fn ($year): bool => filled($year))
            ->mapWithKeys(fn ($year): array => [(string) $year => (string) $year])
            ->all();
    }
}
