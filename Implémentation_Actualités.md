# Implémentation — Page Actualités

> Fichier mémoire de la migration de la maquette statique `actualites.html` vers
> l'application Laravel OAAT.
>
> Dernière mise à jour : 1 décembre 2026

---

## 1. Résumé de l'existant

### 1.1 Backend — ce qui est déjà en place ✅
### 1.1 Backend — ce qui est déjà en place ✅
| **Modèle** `Actuality` | ✅ | Traductions (`title`, `summary`, `body`), médias (`cover`), scopes (`published`, `featured`), helper `summary()` remplace l'ancien `excerpt()`, `casts()` pour `published_at`, `is_featured`, **`category`** (enum `ActualityCategory`) |

| Composant | Statut | Notes |
|---|---|---|
| **Modèle** `Actuality` | ✅ | Traductions (`title`, `summary`, `body`), médias (`cover`), scopes (`published`, `featured`), helper `summary()` (saisi, pas extrait auto), `casts()` pour `published_at`, `is_featured` |
| **Controller** `ActualiteController` | ✅ | `index()` (prépare `$categories`, `$years`, `$compteurs`) → vue `pages.actualites-index` ; `show()` → vue `pages.actualites-show` |
| **Routes** `web.php` | ✅ | `GET /actualites` → `actualites.index` ; `GET /actualites/{slug}` → `actualites.show` |
| **Migration table** | ✅ | `2026_09_24_203025_create_actualities_table.php` + `2026_10_03_231034_add_is_featured_to_actualities_table.php` + **`2026_11_28_000001_add_category_to_actualities_table.php`** + **`2026_12_01_001738_add_summary_to_actualities_table.php`** |
| **Seeder** `ActualitySeeder` | ✅ | 2 actualités en brouillon avec `category` (`publication`, `projet`). Idempotent (`updateOrCreate`). |
| **Filament resource** | ✅ | CRUD complet : formulaire bilingue (titre + résumé + corps), Select **catégorie** (enum), image `cover`, date publication, toggle `is_featured`, slug auto-généré ; colonnes `summary` et `category` dans la table |
| **Tests admin** `ActualityResourceTest` | ✅ | Scope published, état brouillon/programmée/en ligne, recherche bilingue, formulaire, seeder |
| **Partial accueil** `_actualites.blade.php` | ✅ | Grille des 3 dernières actualités sur la page d'accueil |

### 1.2 Frontend JS — ce qui est migré ✅

| Section | Statut | Emplacement dans `public/js/oaat.js` |
|---|---|---|
| Section 18 — copie lien `.cp` | ✅ **Modifié** | Ligne 131 : ajout de `data-id` pour URL `#aN` |
| Section 24 — parallaxe `[data-px]` | ✅ **Ajouté** | Lignes 361-363 |
| Section 25 — newsletter `#nl` | ✅ **Ajouté** | Lignes 365-367 |
| Section 26 — filtres + hash `#aN` | ✅ **Ajouté** | Lignes 369-382 |

### 1.3 Ce qui manque ❌

| Composant | Priorité | Détail |
|---|---|---|
| **Vue page** `actualites-index.blade.php` | 🔴 Haute | Page liste complète (hero, filtres, feed, newsletter) |
| **Vue page** `actualites-show.blade.php` | 🔴 Haute | Page détail d'un article |
| **Partials** (4 nouveaux) | 🔴 Haute | Voir §2 |
| **Champ `category`** sur `Actuality` | 🟡 Moyenne | Requis pour les filtres de la maquette |
| **Newsletter backend** | 🟡 Moyenne | Stockage des abonnés (modèle + migration) |
| **Tests fonctionnels** | 🟢 Basse | Test de la page HTTP |
| **Traductions** des textes d'interface | 🟢 Basse | Libellés des catégories, newsletter, etc. |

---

## 2. Pages à créer

### 2.1 `pages/actualites-index.blade.php`

---

## 3. Partials à créer (4 nouveaux)

### 3.1 `_actualites_hero.blade.php`

**Fichier** : `resources/views/partials/_actualites_hero.blade.php`

**Variables** : `$page` (Page CMS), `$compteurs`, `$locale`, `$t`, `$years`

**Contenu** (d'après le `<section id="top">` de `actualites.html`) :

1. Fil d'Ariane : Accueil › Actualités
2. Titre H1 : "Actualités" / "News"
3. Sous-titre : description de la page
4. Badge compteur : "N articles depuis YYYY"
5. Liens d'ancrage vers les années (générés depuis `$years`)
6. Encart contact presse (nom + email, depuis `$settings`)
7. Décoration SVG (courbes animées `animate-dash`)

**Pattern** : partial autonome (la maquette a des éléments uniques comme les
courbes SVG et les ancres années qui ne sont pas dans `_hero_simple`).

### 3.2 `_actualites_filters.blade.php`

**Fichier** : `resources/views/partials/_actualites_filters.blade.php`

**Variables** : `$categories`, `$locale`, `$t`

**Contenu** (d'après `#ct` de la maquette) :

1. Barre sticky `lg:sticky lg:top-[60px]`
2. Tablist `#ct` avec un bouton par catégorie + "Toutes"
3. Champ de recherche `#q` avec icône
4. Compteur de résultats `#rc`

**Comportement JS** : déjà implémenté dans §26 de `oaat.js` (filtre par
`data-cat` et recherche plein texte via `data-q`).

### 3.3 `_actualites_feed.blade.php`

**Fichier** : `resources/views/partials/_actualites_feed.blade.php`

**Variables** : `$actualites`, `$locale`, `$t`

**Contenu** (d'après `<div id="feed">` de la maquette) :

1. **Article à la une** (`#a1`) : si `is_featured`, extrait du flux et affiché
   en grand format avec `data-px` sur l'image (parallaxe §24)
2. **Groupes d'années** `.yg` : itération par année (`$published_at->year`),
   chaque groupe a `id="yNNNN"`
3. **État vide** `#em` : masqué par défaut, affiché par JS quand aucun résultat

**Attributs JS attendus sur chaque article `<article>`** :
- `data-cat="{{ $actu->category }}"`
- `data-q="{{ $actu->normalizedQuery() }}"` (titre + extrait normalisés)
- `id="a{{ $loop->iteration }}"`
- Bouton `.cp` avec `data-id="a{{ $loop->iteration }}"`
- Image de l'article à la une : `data-px`
- `data-r` pour la révélation au scroll

### 3.4 `_actualites_newsletter.blade.php`

**Fichier** : `resources/views/partials/_actualites_newsletter.blade.php`

**Variables** : `$locale`, `$t`

**Contenu** :

1. Section avec fond `bg-mist` et bordure `border-l-4 border-ochre`
2. Formulaire `#nl` avec `action` pointant vers le endpoint newsletter
3. Champ email `#ne`, message d'erreur `#ner`, bouton `#nb`
4. Input caché `#cpi` pour le presse-papiers

**Comportement JS** : déjà implémenté dans §25 de `oaat.js`. Endpoint backend
requis pour la soumission réelle (voir §6).

---


## 4. Champ `category` — implémenté ✅

### 4.1 Enum `ActualityCategory` (NEUF)

**Fichier** : `app/Enums/ActualityCategory.php`

Pattern `DocumentType` : implémente `HasLabel` et `HasColor`.

| Valeur enum | Libellé | Couleur Filament |
|---|---|---|
| `communique` | Communiqué | `info` |
| `evenement` | Événement | `warning` |
| `projet` | Projet | `primary` |
| `rapport` | Rapport | `gray` |
| `publication` | Publication | `success` |
| `document` | Document officiel | `danger` |
| `divers` | Divers | `gray` |

### 4.2 Migration (NEUVE)

`database/migrations/2026_11_28_000001_add_category_to_actualities_table.php`

```php
Schema::table('actualities', function (Blueprint $table) {
    $table->string('category', 50)->nullable()->index()->after('body');
});
```

### 4.3 Modèle `Actuality` (MODIFIÉ)

- `#[Fillable(['title', 'slug', 'body', 'category', 'published_at', 'is_featured'])]`
- `casts()` : `'category' => ActualityCategory::class`
- Méthode `normalizedQuery(string $locale = 'fr'): string` (NEUVE)

### 4.4 Filament (MODIFIÉ)

**Form** `ActualityForm.php` — Select dans section `Publication` :

```php
Select::make('category')
    ->label('Catégorie')
    ->options(ActualityCategory::class)
    ->native(false)
    ->placeholder('—')
    ->helperText('Permet aux visiteurs de filtrer les actualités par famille de contenu sur le site public.'),
```

**Table** `ActualitiesTable.php` — colonne badge :

```php
TextColumn::make('category')
    ->label('Catégorie')
    ->badge()->sortable()->toggleable(),
```

### 4.5 Seeder (MODIFIÉ)

```php
'category' => 'publication',
'category' => 'projet',
```

### 4.6 Controller (MODIFIÉ)

`ActualiteController@index` prépare désormais :

```php
$categories = ActualityCategory::cases();
$years = $actualites->pluck('published_at')->map(fn ($d) => $d?->year)->filter()->unique()->sort();
$compteurs = ['articles' => ..., 'years' => ..., 'annee_debut' => ...];
```## 5. Évolution du contrôleur

### 5.1 `ActualiteController@index`

Mettre à jour pour préparer les données de la page liste :

```php
public function index(string $locale): mixed
{
    $settings = Setting::current();

    $actualites = Actuality::query()
        ->published()
        ->latest('published_at')
        ->get();

    $categories = config('oaat.actualites.categories');
    $years = $actualites
        ->pluck('published_at')
        ->map(fn ($d) => $d?->year)
        ->filter(fn ($y) => $y !== null)
        ->unique()
        ->sort('desc');

    $compteurs = [
        'articles'    => $actualites->count(),
        'years'       => $years->count(),
        'annee_debut' => $years->last() ?? null,
    ];

    return view('pages.actualites-index', compact(
        'actualites', 'categories', 'years', 'compteurs', 'settings', 'locale'
    ));
}
```

### 5.2 `ActualiteController@show`

À compléter avec l'affichage de l'article complet (slug → article, médias,
navigation précédent/suivant).

---

## 6. Newsletter — Backend

### 6.1 Approche retenue

Deux options possibles (à trancher avec le client) :

| Option | Description | Effort |
|---|---|---|
| **A — Stockage local** | Modèle `Subscriber` + table `subscribers` (email, subscribed_at, token désabonnement) | ~½ journée |
| **B — Service externe** | Appel API type Mailchimp / Sendinblue / MailerLite | Dépend du service |

**Recommandation provisoire** : Option A (stockage local simple) pour le MVP,
évolutif vers un service externe ultérieurement.

### 6.2 Si option A (recommandée)

- Migration `create_subscribers_table` avec `email` (unique, indexé) et
  `subscribed_at`
- Modèle `Subscriber` avec validation d'email (pattern Laravel)
- Controller `NewsletterController@subscribe` (POST simple)
- Route `POST /newsletter/subscribe` → `newsletter.subscribe`
- Mise à jour du JS section 25 pour POST vers le endpoint

---

## 7. Tests fonctionnels

Créer `tests/Feature/ActualitesPageTest.php` :

```php
class ActualitesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_actualites_repond(): void
    {
        $this->get('/fr/actualites')->assertOk();
    }

    public function test_la_page_affiche_les_actualites_publiees(): void
    {
        // Créer 3 actualités publiées + 1 brouillon
        // Vérifier que seules 3 sont affichées
    }

    public function test_la_page_affiche_un_message_si_aucune_actualite(): void
    {
        // Aucune actualité publiée → message "Aucune actualité"
    }
}
```

---

## 8. Checklist d'implémentation

### Phase 1 — Page liste (MVP)

- [✓] JS migré (sections 24-26 de `oaat.js`)
- [✓] Ajouter le champ `category` au modèle + migration
- [✓] Mettre à jour `ActualitySeeder` avec des catégories
- [✓] Mettre à jour `ActualityForm` (Filament) avec le select catégorie
- [✓] Ajouter l'enum `ActualityCategory` (pattern DocumentType)
- [ ] Créer `_actualites_hero.blade.php`
- [ ] Créer `_actualites_filters.blade.php`
- [ ] Créer `_actualites_feed.blade.php`
- [ ] Créer `_actualites_newsletter.blade.php`
- [ ] Créer `pages/actualites-index.blade.php`
- [ ] Mettre à jour `ActualiteController@index`

### Phase 2 — Page détail

- [ ] Créer `pages/actualites-show.blade.php`
- [ ] Compléter `ActualiteController@show`
- [ ] Navigation précédent/suivant entre articles

### Phase 3 — Newsletter (si option A)

- [ ] Migration `create_subscribers_table`
- [ ] Modèle `Subscriber` avec validation
- [ ] Controller + route POST
- [ ] Lier le JS section 25 au endpoint

### Phase 4 — Tests & finitions

- [ ] `ActualitesPageTest.php`
- [ ] Tester l'état vide `#em`
- [ ] Tester les filtres (catégorie + recherche)
- [ ] Vérifier le lien direct `#aN`
- [ ] Vérifier la copie de lien `.cp`

---

## 9. Notes techniques

### 9.1 Attribut `data-q` et normalisation

Les articles doivent avoir un attribut `data-q` contenant le titre + extrait
normalisés (sans accents, minuscules) pour la recherche JS §26.

**Approche** : ajouter une méthode `normalizedQuery()` au modèle `Actuality` :

```php
public function normalizedQuery(string $locale = 'fr'): string
{
    $text = str_lower(trim(strip_tags(
        ($this->getTranslation('title', $locale) ?? '') . ' ' .
        ($this->excerpt($locale) ?? '')
    )));

    $replacements = [
        ['é', 'e'], ['è', 'e'], ['ê', 'e'], ['ë', 'e'],
        ['à', 'a'], ['â', 'a'], ['ä', 'a'],
        ['ù', 'u'], ['û', 'u'], ['ü', 'u'],
        ['ô', 'o'], ['ö', 'o'],
        ['î', 'i'], ['ï', 'i'],
        ['ç', 'c'],
        ['œ', 'oe'],
    ];

    foreach ($pair in $replacements) {
        $text = str_replace($text, $pair[0], $pair[1]);
    }

    // Supprimer les caractères non alphanumériques (sauf espaces)
    return preg_replace('/[^a-z0-9\\s]/', '', $text);
}
```

### 9.2 `#cpi` — Input copie

L'input `#cpi` (utilisé par la méthode de secours `document.execCommand('copy')`)
doit exister dans la page. Il peut être placé :
- Dans le layout `app.blade.php` (disponible partout)
- Ou dans `_actualites_feed.blade.php`

À vérifier : actuellement le layout ne contient pas `#cpi`. Le JS section 18
référence `$('#cpi')` sans le créer → ajouter `<input id="cpi" class="sr-only">`
quelque part si pas déjà fait.

### 9.3 Newsletter — non fonctionnelle sans backend

La section 25 JS simule une soumission réussie après 1,1 seconde. Tant que le
endpoint backend n'est pas câblé, le formulaire est purement décoratif.

---

## 10. Références

- Maquette statique : `/actualites.html` (82 lignes)
- JS migré : `/public/js/oaat.js` (sections 24-26, 383 lignes total)
- Modèle actuel : `/app/Models/Actuality.php`
- Controller : `/app/Http/Controllers/Public/ActualiteController.php`
- Routes : `/routes/web.php` (lignes 60-64)
- Partial accueil : `/resources/views/partials/_actualites.blade.php`
- PATTERNS : `/PATTERNS.md`
- Config : `/config/oaat.php`
- Référence galerie : `/Implémentation_Album.md`

### 4.3 Mise à jour Filament

Ajouter `Select::make('category')` dans `ActualityForm` :

```php
Select::make('category')
    ->label('Catégorie')
    ->options(fn () => config('oaat.actualites.categories')
        ->mapWithKeys(fn ($slug, $labels) => [$slug => $labels['fr']]))
    ->placeholder('—')
    ->helperText('Permet aux visiteurs de filtrer les actualités par catégorie.'),
```

### 4.4 Mise à jour seeder

Ajouter `'category' => 'publication'` aux deux entrées de `ActualitySeeder`.
Structure de la page (inspirée de la maquette `actualites.html` et des patterns `PATTERNS.md`) :

```blade
@extends('layouts.app')
@php $locale ??= 'fr'; $t = fn($fr, $en) => $locale === 'en' ? $en : $fr; @endphp

@section('meta_title') ... @endsection
@section('meta_description') ... @endsection

@section('content')
    @include('partials._actualites_hero', [...])
    @include('partials._actualites_filters', [...])
    @include('partials._actualites_feed', [...])
    @include('partials._actualites_newsletter', [...])
@stop
```

#### Variables passées par le contrôleur

```php
$actualites    → Collection<Actuality>   // toutes les publiées, triées par published_at desc
$settings      → Setting                 // pour les coordonnées (email presse)
$locale        → string
$categories    → array                   // [['slug' => 'communique', 'fr' => 'Communiqué', 'en' => 'Press release'], ...]
$years         → array<int>              // années de publication distinctes, triées desc
```

### 2.2 `pages/actualites-show.blade.php`

Page détail d'un article (à implémenter en phase 2).

---

## 11. Champ `summary` — Résumé saisi

> Implémenté le 1er décembre 2026. Remplace l'ancien helper `excerpt()` qui
> découpait automatiquement les 100 premiers caractères du corps (non professionnel).

### Problème

L'ancien `excerpt()` prenait 100 caractères du `body` (HTML retiré) avec
`Str::limit()`. Résultat : un texte tronqué qui commence n'importe où, pas de
contrôle éditorial. Inadapté pour une organisation qui communique.

### Solution

Un champ `summary` (text, nullable, stocké en JSON pour les traductions) que
l'administrateur remplit volontairement dans le formulaire Filament :

- Migration : `2026_12_01_001738_add_summary_to_actualities_table.php`
- Colonne placée **après `title`** (cohérence logique : titre → résumé → corps)
- Modèle : `Fillable` + `Translatable` (`'summary'`) + méthode `summary()`
- Helper `excerpt()` supprimé, `summary()` le remplace partout

### Fichiers modifiés

| Fichier | Changement |
|---|---|
| `app/Models/Actuality.php` | `#[Fillable(…, 'summary', …)]`, `#[Translatable('title', 'summary', 'body')]`, méthode `summary()` remplace `excerpt()`, `normalizedQuery()` utilise `summary()` |
| `app/Filament/Resources/Actualities/Schemas/ActualityForm.php` | `Textarea::make('summary.fr')` + `summary.en` (rows=3, maxLength=500) dans chaque onglet de langue |
| `app/Filament/Resources/Actualities/Tables/ActualitiesTable.php` | Colonne `summary_fr` (limit=80) masquée par défaut, toggleable |
| `resources/views/partials/_actualites.blade.php` | `$actu->excerpt($locale)` → `$actu->summary($locale)` |
| `resources/views/partials/_actualites_feed.blade.php` | Idem (2 occurrences : une + flux) |
| `database/seeders/ActualitySeeder.php` | `'summary' => ['fr' => …, 'en' => …]` sur les 2 actualités |
| `database/migrations/2026_12_01_001738_add_summary_to_actualities_table.php` | NEUF — `$table->text('summary')->nullable()->after('title')` |

### Comportement

- `$actu->summary('fr')` retourne la chaîne saisie, ou `''` si vide
- Les vues reçoivent une chaîne vide plutôt qu'une découpe automatique
- Si vide, le conteneur `<p>` s'affiche vide (élément sans texte : 0px de hauteur, pas de rendu visible gênant côté front)

### Si l'administrateur ne remplit pas le résumé

Le champ `summary` est nullable → chaîne vide en PHP → la vue affiche un
`<p></p>` vide (élément sans contenu, pris en charge par le flow sans impact
visuel). Le rédacteur voit le champ dans le formulaire et comprend qu'il doit
le remplir via les helperText. À terme, on pourra rendre le champ `required`
sur le formulaire.

### Amélioration future possible

- Rendre `summary` required sur le formulaire (pas de perte de données)
- Ajouter un fallback : si `summary` est vide, afficher un extrait du `body`
  (dans la vue, pas dans le modèle) — mais le comportement actuel est meilleur
  : ça pousse l'admin à remplir le champ.