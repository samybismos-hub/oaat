<?php

namespace App\Models;

use App\Enums\DocumentTheme;
use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\Attributes\Translatable;
use Spatie\Translatable\HasTranslations;

#[Fillable(['title', 'type', 'theme', 'published_at'])]
#[Translatable('title')]
class Document extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            // 'rapport' devient une valeur de l'enum : le libellé (« Rapport
            // d'activité ») et la couleur de la pastille en découlent.
            // La colonne est nullable : un document sans nature reste possible.
            'type' => DocumentType::class,
            // Le thème (sujet transversal) : libellé et couleur de pastille
            // viennent de l'enum. Nullable : un document sans thème reste possible.
            'theme' => DocumentTheme::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('file')
            ->singleFile()
            ->useDisk('public')
            ->storeConversionsOnDisk('public');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
