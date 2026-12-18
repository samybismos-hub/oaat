<?php

namespace App\Support\Search;

use Illuminate\Database\Eloquent\Builder;

/**
 * Recherche « contient » sur une colonne JSON bilingue (`{"fr": …, "en": …}`).
 *
 * `where('title->fr', 'like', …)` compile en `JSON_UNQUOTE(JSON_EXTRACT(…))`
 * sur MySQL : cette expression porte la collation `utf8mb4_bin`, le `LIKE` y
 * devient donc sensible à la casse (« catalogue » ne trouve pas « Catalogue »).
 * On force la collation des colonnes du projet (`utf8mb4_unicode_ci`) avant la
 * comparaison. Sur SQLite, `json_extract` renvoie déjà du texte : `lower()`
 * suffit.
 *
 * La valeur recherchée n'est jamais échappée : `%` et `_` restent des
 * jokers SQL, comme avant ce correctif (aucun test ne s'appuie dessus).
 */
class JsonSearch
{
    /**
     * Contrainte `AND` : la colonne JSON contient la recherche.
     *
     * @param  string  $column  nom de la colonne (`title`, `name`, …)
     * @param  ?string  $locale  langue du JSON ; `null` = document entier
     */
    public static function where(Builder $query, string $column, ?string $locale, string $search): Builder
    {
        return self::match($query, 'whereRaw', $column, $locale, $search);
    }

    /**
     * Contrainte `OR` : la colonne JSON contient la recherche.
     */
    public static function orWhere(Builder $query, string $column, ?string $locale, string $search): Builder
    {
        return self::match($query, 'orWhereRaw', $column, $locale, $search);
    }

    private static function match(Builder $query, string $method, string $column, ?string $locale, string $search): Builder
    {
        $path = $locale === null ? '$' : '$."'.$locale.'"';
        $needle = '%'.trim($search).'%';

        $sql = $query->getQuery()->getConnection()->getDriverName() === 'mysql'
            ? "json_unquote(json_extract(`{$column}`, ?)) collate utf8mb4_unicode_ci like ?"
            : "lower(json_extract(`{$column}`, ?)) like lower(?)";

        return $query->{$method}($sql, [$path, $needle]);
    }
}
