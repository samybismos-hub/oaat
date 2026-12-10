# Implémentation — Page Actualités

> Fichier mémoire de la migration de la maquette statique `actualites.html` vers
> l'application Laravel OAAT.
>
> Dernière mise à jour : **14 décembre 2026** — reflet exact du code sur disque
> après la session de relecture / correction des catégories bilingues.

---

## 1. Résumé de l'existant

### 1.1 Backend — ce qui est en place ✅

| Composant | Statut | Notes |
|---|---|---|
| **Modèle** `Actuality` | ✅ | `Fillable(['title','slug','summary','body','category','published_at','is_featured'])` + `Translatable('title','summary','body')` ; médias (`cover`) ; scopes `published`, `featured` ; `summary($locale)` remplace `excerpt()` ; `normalizedQuery($locale)` pour JS §26 ; `casts()` sur `published_at`, `is_featured`, `category` (enum) |
| **Controller** `ActualiteController` | ✅ | `index($locale)` prépare `$categories`, `$years`, `$compteurs` (avec `annee_fin`) → `pages.actualites-index` ; `show($locale, $slug)` existe mais **vue absente** → 500 (dette §8) |
| **Routes** `web.php` | ✅ | `GET /actualites` → `actualites.index` ; `GET /actualites/{slug}` → `actualites.show` |
| **Migrations** (4) | ✅ | `create_actualities` + `add_is_featured` + **`add_category`** + **`add_summary`** |
| **Seeder** `ActualitySeeder` | ✅ | 2 actualités brouillon, catégories `publication` + `projet`, summary bilingue, idempotent |
| **Enum** `ActualityCategory` | ✅ | 7 valeurs, `getLabel()` (FR/HasLabel), `getLabelFor($locale)` (FR/EN public), `getColor()` |
| **Filament resource** | ✅ | CRUD complet : formulaire bilingue (titre+résumé+corps), Select catégorie (enum), image cover, date, toggle une, slug ; table avec colonnes et filtre état |
| **Tests admin** `ActualityResourceTest` | ✅ | 6 tests : scope, menu, états, recherche bilingue, formulaire, slug, cover, seeder |
| **Partial accueil** `_actualites.blade.php` | ✅ | Grille 3 dernières, utilise `summary($locale)` |

### 1.2 Frontend JS — migré ✅

| Section | Rôle | Lignes `oaat.js` | Statut |
|---|---|---|---|
| §24 | Parallaxe `[data-px]` (image une) | 361-363 | ✅ Actif |
| §25 | Newsletter `#nl` (simulation) | 365-367 | ⚠️ Inactif (pas inclus dans la page) |
| §26 | Filtres + lien direct `#aN` | 369-382 | ✅ **Actif** |

### 1.3 Vues et partials — créés ✅

| Fichier | Statut | Notes |
|---|---|---|
| `pages/actualites-index.blade.php` | ✅ | Assemble hero → filtres → feed → callTo. Inclut `<input id="cpi">`. |
| `_actualites_hero.blade.php` | ✅ | Fil d'Ariane, compteurs, H1, ancres années |
| `_actualites_filters.blade.php` | ✅ | Tablist `#ct` avec `getLabelFor($locale)`, `#q`, `#rc` |
| `_actualites_feed.blade.php` | ✅ | Une + flux années + état vide `#em` |
| `_actualites_callTo.blade.php` | ✅ | **Remplace newsletter.** CTA contact (bg-lake, 2 boutons) |

### 1.4 Ce qui manque ❌

| Composant | Priorité | Détail |
|---|---|---|
| `pages/actualites-show.blade.php` | 🔴 **Haute** | Page détail absente → 500. Liens déjà présents dans feed et accueil. |
| `ActualitesPageTest` | 🟡 Moyenne | Test fonctionnel de la page index |
| Navigation previous/next | 🟢 Basse | Bloqué par show |
| Newsletter backend | ⚪ Abandonné | Remplacé par CTA. JS §25 inactif. |

---

## 2. Pages

### 2.1 `pages/actualites-index.blade.php` ✅

Assemble 4 partials : `_actualites_hero`, `_actualites_filters`, `_actualites_feed`, `_actualites_callTo`.

Variables : `$actualites`, `$categories` (enum cases), `$years`, `$compteurs`, `$settings`, `$locale`.

### 2.2 `pages/actualites-show.blade.php` ❌

N'existe pas. Voir §8 dette.

---

## 3. Partials

### 3.4 `_actualites_callTo.blade.php` ✅

**Variables** : `$locale`, `$settings`

- Section `bg-late` avec titre bilingue
- Bouton « Contacter la rédaction » → `route('contact', ['objet'=>'i'])`
- Bouton « Proposer un partenariat » → `route('contact', ['objet'=>'p'])`
- **Remplace la newsletter** (pas de formulaire `#nl` dans la page)

---

## 4. Champ `category` — implémenté ✅

### 4.1 Enum `ActualityCategory`

| Valeur | `getLabel()` (FR) | `getColor()` | `getLabelFor('en')` |
|---|---|---|---|
| `communique` | Communiqué | `info` | Press release |
| `evenement` | Événement | `warning` | Event |
| `projet` | Projet | `primary` | Project |
| `rapport` | Rapport | `gray` | Report |
| `publication` | Publication | `success` | Publication |
| `document` | Document officiel | `danger` | Official document |
| `divers` | Divers | `gray` | Miscellaneous |

**Deux méthodes de libellé :**
- `getLabel()` : FR uniquement — **ne pas supprimer** (contrat `HasLabel` Filament).
- `getLabelFor(string $locale = 'fr')` : FR/EN — vues publiques (`_actualites_filters`, `_actualites_feed`).

### 4.2 Migration

`add_category_to_actualities_table` : `$table->string('category', 50)->nullable()->index()->after('body')`.

### 4.3 Modèle

`#[Fillable([…,'category',…])]` + `casts()` → `ActualityCategory::class`.

### 4.4 Filament

**Form** : `Select::make('category')->options(ActualityCategory::class)`.
**Table** : `TextColumn::make('category')->badge()->sortable()->toggleable()`.

### 4.5 Seeder

```php
['category' => 'publication', …],
['category' => 'projet', …],
```

### 4.6 Controller

```php
$categories = ActualityCategory::cases();   // Collection d'enum
```

---

## 5. Contrôleur — code actuel

### 5.1 `index(string $locale)`

```php
public function index(string $locale): mixed
{
    $settings = Setting::current();

    $actualites = Actuality::query()
        ->published()
        ->latest('published_at')
        ->get();

    $categories = ActualityCategory::cases();

    $years = $actualites
        ->pluck('published_at')
        ->map(fn ($d) => $d?->year)
        ->filter(fn ($y) => $y !== null)
        ->unique()
        ->sort();

    $compteurs = [
        'articles'    => $actualites->count(),
        'years'       => $years->count(),
        'annee_debut' => $years->first() ?? null,
        'annee_fin'   => $years->last() ?? null,
    ];

    return view('pages.actualites-index', compact(
        'actualites', 'categories', 'years', 'compteurs', 'settings', 'locale'
    ));
}
```

**Important** : `$categories` = `ActualityCategory::cases()` (collection d'enum), pas un array associatif. Vues : `$cat->getLabelFor($locale)`.

### 5.2 `show(string $locale, string $slug)`

```php
public function show(string $locale, string $slug): mixed
{
    $actualite = Actuality::query()
        ->where('slug', $slug)
        ->firstOrFail();

    return view('pages.actualites-show', [
        'actualite' => $actualite,
        'locale'    => $locale,
    ]);
}
```

Existe mais **inutilisable** (vue `pages.actualites-show` absente).

---

## 6. Frontend JS — détail

### §24 — Parallaxe `data-px` (lignes 361-363)

Déjà dans `oaat.js` avant migration. Effet sur l'image de l'article à la une.

### §25 — Newsletter `#nl` (lignes 365-367)

Simulation pure (validation email, 1.1s, toast). Aucun endpoint. **Non inclus** dans la page.

### §26 — Filtres + lien direct `#aN` (lignes 369-382)

- Clic `button[data-c]` → filtre catégorie
- Saisie `#q` → normalisation NFD + minuscules → filtre `data-q`
- Bouton « Réinitialiser » dans `#em` → reset tout
- Hash `#aN` → scroll + surlignage temporaire `ring-ochre/50`

---
### 3.1 `_actualites_hero.blade.php` ✅

**Variables** : `$compteurs`, `$years`, `$settings`, `$locale`

1. Fil d'Ariane (Accueil › Actualités)
2. Badge compteur : « N actualités » + plage `annee_debut–annee_fin`
3. H1 bilingue
4. Sous-titre (description)
5. Liens ancrage `#yNNNN` (depuis `$years`)
6. Pas d'encart contact presse (remplacé par CTA)

### 3.2 `_actualites_filters.blade.php` ✅

**Variables** : `$categories`, `$actualites`, `$locale`

- `#ct` avec `button[data-c]` : « Toutes » + 1 par enum
- Bouton actif : `border-ochre text-lake`
- Texte : `$cat->getLabelFor($locale)` (bilingue)
- `#q` recherche, `#rc` compteur

### 3.3 `_actualites_feed.blade.php` ✅

**Variables** : `$actualites`, `$locale`

- **Une** (`#une`) : premier article avec parallaxe `data-px`
- **Groupes d'années** (`.yg#yNNNN`)
- **État vide** `#em` (affiché par JS)
- Attributs JS : `data-cat`, `data-q` (normalizedQuery), `data-r`, `id=aN`, `.cp[data-id]`
- Badge catégorie : `$actu->category->getLabelFor($locale)`


Mise à jour : §1.1 (modèle), §1.3, __§2.2__ (la vue `show` passe en ✅), __§5.2__ (nouveau code du contrôleur), §4/§7 (photo), + nouvelle sous-section « Champs éditoriaux de la fiche actualité ».
