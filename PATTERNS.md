# PATTERNS — Conventions du projet OAAT

> **À consulter avant toute implémentation.** Ce fichier est la référence des
> conventions de code du site public. Tout écart doit être signalé et documenté.

---

## 1. Stack & outils

| Élément | Version / Choix | Notes |
|---|---|---|
| PHP | `^8.3` | `number_format` localisé, attributs PHP (`#[...]`), enums strictes |
| Laravel | `^13.17` | — |
| Filament | `^5.8` | fiche d'admin par modèle ; enums implémentant `HasLabel`/`HasColor` |
| spatie/laravel-translatable | `^6.14` | colonnes JSON `*_translatable` |
| spatie/laravel-medialibrary | `^11.23` | conversions `nonQueued()` |
| Front | Tailwind (maquette, sans framework JS) | rendu **100 % serveur** |
| Tests | PHPUnit `^12` (`php artisan test`) | env `testing` → SQLite |

**Dossiers de travail** : `app/Models`, `app/Http/Controllers/Public`,
`app/Enums`, `resources/views/pages`, `resources/views/partials`,
`config/oaat.php`, `database/seeders`, `database/migrations`, `tests/Feature`.

---

## 2. Architecture générale — le trinôme

**1. Contrôleur = préparateur de données.** Toute la logique métier vit dans le
contrôleur (ou le modèle) : filtres, tris, comptages, calculs de périodes,
préparation de tableaux prêts à afficher. La vue ne calcule rien.

**2. Vue `pages/*` = carte de visite.** Une page `pages/*.blade.php` est un
assemblage d'`@include('partials._xxx', [...])`, un bloc SEO, et rien de plus.
Exemple canonique : `pages/home.blade.php` (8 partials).

**3. Partials = briques réutilisables** :
`_hero_simple`, `_hero_carrousel`, `_chiffres`, `_about`, `_domaines`,
`_projets`, `_actualites`, `_partenaires`, `_carte_projet`, `_footer`,
`_header`, `_topbar`.

**Règle d'or** : si une vue dépasse ~80 lignes, c'est qu'elle contient de la
logique ou qu'il manque des partials. (Exception documentée :
`pages/domaines-index`, §10.)

---

## 3. Bilingualisme & routage

### Routeur — `routes/web.php`

```php
Route::group(
    [
        'prefix' => '{locale?}',
        'where' => ['locale' => '(fr|en)'],
        'middleware' => [SetLocale::class],
    ],
    function () { /* toutes les routes */ },
);
```

- Toutes les routes sont préfixées `{locale?}`. La racine `/` redirige vers
  `/fr/` via le middleware `SetLocale`.
- **Noms de routes** : `accueil`, `organisation`, `domaines.index`,
  `domaines.show`, `projets.index`, `projets.show`, `actualites.index`,
  `actualites.show`, `documents.index`, `galerie.index`, `galerie.show`,
  `partenaires`, `contact`, `contact.send`, `besoin`, `besoin.send`.

### Middleware — `app/Http/Middleware/SetLocale.php`

```php
$locale = Str::lower($request->route('locale') ?? 'fr');
if (! in_array($locale, ['fr', 'en'])) { $locale = 'fr'; }
App::setLocale($locale);
view()->share('locale', $locale);
```

Il **partage** `$locale` avec toutes les vues. Les vues le re-définissent
quand même en tête (ordre d'évaluation des sections Blade).

### Signature d'un contrôleur public

Le contrôleur reçoit **toujours** `string $locale` en premier paramètre :

```php
public function index(string $locale): mixed
```

---

## 4. Pattern de la vue — en-tête & assemblage

### Les 4 lignes obligatoires en tête de vue

```blade
{{-- pages/xxx.blade.php — description courte + partial(s) utilisé(s) + variables
     Disponibles (depuis XxxController) : $page, $stats, $locale … --}}
@php
    $locale ??= 'fr';
    $t = fn($fr, $en) => $locale === 'en' ? $en : $fr;
@endphp
@extends('layouts.app')
```

Le commentaire d'en-tête documente le partial consommé et les variables reçues
(pattern visible dans `home`, `_carte_projet`, etc.).

### SEO — sections du layout

```blade
@section('meta_title')
    {{ $page?->seoTitle($locale) ?: 'Fallback' }}
@endsection

@section('meta_description')
    {{ $page?->seoDescription($locale) }}
@endsection
```

Puis `@section('content') … @stop`, et éventuellement `@push('head')` /
`@push('scripts')` pour les ajouts spécifiques.

### Assemblage de partials

```blade
@include('partials._hero_simple', [
    'page'   => $pageProjets,
    'stats'  => [
        ['valeur' => $compteurs['realises'] ?? 0, 'fr' => '…', 'en' => '…'],
    ],
    'locale' => $locale,
])
```

---

## 5. `$t` et traduction inline

Partout dans les vues : `$t('Français', 'English')`. Pour le texte éditorial
stocké en base (traduit), utiliser le modèle avec **repli sur le français**
quand la clé de la langue est vide :

```php
$value = $model->getTranslation('name', $locale) ?: $model->getTranslation('name', 'fr') ?: '';
```

### Aucun texte éditorial de repli dans les vues

Une vue ne contient **jamais** le contenu éditorial de secours : si la donnée
est absente, on n'affiche **rien** (chaîne vide, `@if (filled(...))`) ou la
section disparaît avec son entrée de sous-navigation. Les seuls textes écrits
dans un Blade sont les libellés d'interface (titres de section, « Lire la
suite », etc.), passés par `$t()`.

```blade
@if ($has['mission'])          {{-- section ET lien de sous-nav, même condition --}}
    …
@endif
```

Ce qui est éditorial vit en base (Filament) ; ce qui est figé par le design vit
dans `config/oaat.php` (§12). Les deux sont lus par le contrôleur, jamais
recopiés dans la vue « au cas où ».

---

## 6. Modèles — conventions

### Attributs PHP

```php
#[Fillable(['slug', 'title', 'body', …'])]
#[Translatable('title', 'body', 'meta_title', '…')]
class Page extends Model implements HasMedia
{
    use HasTranslations /*, HasFactory, InteractsWithMedia */;

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,   // enum
            'is_featured' => 'boolean',
            'start_date' => 'date',
            'budget_amount' => 'decimal:2',
        ];
    }
}
```

### `getRouteKeyName()`

Toujours `'slug'` pour les entités publiques (Domain, Page, Project…).

### Scope `published()`

```php
public function scopePublished(Builder $query): Builder
{
    return $query->whereNotNull('published_at')->where('published_at', '<=', now());
}
```

### Media (Spatie)

```php
public function registerMediaCollections(): void
{
    $this->addMediaCollection('hero')->singleFile()
         ->useDisk('public')->storeConversionsOnDisk('public');
}
public function registerMediaConversions(?Media $media = null): void
{
    $this->addMediaConversion('banner')->width(1920)->height(800)->nonQueued();
}
```

**Toujours `useDisk('public')`** : le disk par défaut `local` casse l'affichage
public (cf. commentaire dans `Page.php`).

### Médias galerie (Album)

`Album` expose la collection **`photos`** (disque `public`) avec deux
conversions `nonQueued()` : `thumb` (200×150) et `card` (800×600). C'est le
contrat d'image de la page galerie — les vues n'utilisent que ces deux
conversions. Relation `belongsTo(Project)`.

**Métadonnées par photo** : la colonne JSON `media.custom_properties` (contrat
des clés : §3.3 de `Implémentation_Album.md`). Deux conventions :

- **Écriture** : l'onglet « Métadonnées des photos » de la fiche album
  (`PhotosRelationManager` + `MediaMetadataForm`). Les champs Filament portent
  des chemins d'état préfixés `custom_properties.` (notation pointée) ; comme
  Filament **remplace la colonne entière**, l'action « Modifier » **fusionne**
  les clés existantes (`array_merge`) pour ne rien perdre.
- **Téléversement** : `SpatieMediaLibraryFileUpload::customProperties()` accepte
  une **Closure** évaluée **par fichier** — c'est là que `w`/`h`/`ori` sont figés
  (`TemporaryUploadedFile::dimensions()`), puis affichés en lecture seule.

**Jeu de démonstration** : `AlbumSeeder` (lot C, §6.C) crée 3 albums et 12
photos décrites, pour que la galerie publique ait de la donnée sans passer par
l'administration. Trois règles y sont établies, à respecter par tout seeder de
médias :

- les images sont **générées par GD** dans `storage/app/demo-galerie/` (aucun
  appel réseau : les tests restent hors-ligne) ;
- l'ajout passe par `addMedia($path)->preservingOriginal()->usingFileName(…)
  ->withCustomProperties([…])->toMediaCollection('photos')` — **sans
  `preservingOriginal()`, Spatie déplace le fichier source** et l'image est
  régénérée à chaque seed ;
- l'idempotence se conditionne sur `Media::count()`, **jamais** sur
  `Album::count()` (un album de démonstration existait déjà, le seeder ne
  faisait donc rien). Les albums, eux, sont posés par `updateOrCreate` (slug).

> Piège : MySQL **réordonne les clés des objets JSON** → ne jamais comparer un
> tableau de `tags` par ordre, toujours par clé.

**Collections (`data-col`) — D13** : le présentateur ajoute **toujours** le slug
de l'album à `col` (les collections saisies à la main restent prioritaires).
Sans ce repli, un simple téléversement (qui ne pose que `w/h/ori`) ne produisait
aucun `data-col` : le bandeau `#cs` et le filtre `.cc[data-col]` restaient
inertes. `GalerieController::buildCollections()` traduit ensuite le code en
**titre d'album** et les partials exposent `data-lfr`/`data-len`, que §23.1 lit
pour remplir `LB.col` (libellé « Collections » de la visionneuse, `#vm6`).

**Hooks DOM** : un `id` de hook doit être **unique dans la page**. Le footer en
dupliquait deux (`#fn` → « Liens rapides », `#so` → réseaux sociaux) : `$('#fn')`
devenait ambigu et le HTML invalide. `GalerieIndexTest` vérifie l'unicité de
~71 identifiants **et** scanne tout doublon d'`id` dans la galerie — tout
nouveau partial doit passer ce garde-fou.

---

## 7. Les libellés d'affichage vivent dans le modèle

**Jamais de `match` / condition de statut dans la vue.** Ce sont des méthodes
de modèle (ex. `app/Models/Project.php`) :

- `year(): ?int` — année d'affichage (`start_date` sinon `end_date`)
- `statutCourt` (`getStatutCourtAttribute`) — `d` = `completed`/`ongoing`,
  `w` = `awaiting_funding`/`planned` (familles de la maquette)
- `statusLabel(?string $locale)` — FR/EN
- `durationLabel(?string $locale)`, `durationParts(): ?array`
- `budgetLabel(?string $locale)`, `beneficiariesLabel(?string $locale)`
- `partnersLabel(?string $locale)`, `funderLabel(?string $locale)`,
  `implementationPartnersLabel(?string $locale)`
- `relatedTo(...)` — statique, paliers de pertinence

Les **bailleurs / partenaires** s'affichent **sans filtre « OU »** : les deux
groupes (`funder` et `implementer`) apparaissent chacun dans leur case. Le rôle
est stocké dans le **pivot** `project_partner.role` (enum `PartnerRole`).

---

## 8. Enums

Implémentent **les deux** contrats Filament (`HasLabel`, `HasColor`) :

```php
enum ProjectStatus: string implements HasColor, HasLabel
{
    case Planned = 'planned';
    // …

    public function getLabel(): string { return match ($this) { … }; }
    public function getColor(): string { return match ($this) { … }; }
}
```

Les rôles partenaires (`funder`, `implementer`) sont typés **dans la classe de
Pivot** :

```php
class ProjectPartner extends Pivot
{
    protected function casts(): array { return ['role' => PartnerRole::class]; }
}

// Relation dans Project :
public function partners(): BelongsToMany
{
    return $this->belongsToMany(Partner::class, 'project_partner')
        ->using(ProjectPartner::class)
        ->withTimestamps()
        ->withPivot('role');
}
```

---

## 9. Les compteurs — toujours en SQL dans le contrôleur

Jamais `count()` dans la vue. Le contrôleur fournit un tableau `$compteurs` :

```php
$compteurs = [
    'domaines' => Domain::query()->count(),
    'projets'  => Project::query()->published()->count(),
    'zones'    => Project::query()->published()
                    ->whereNotNull('city')->where('city', '!=', '')
                    ->distinct()->count('city'),
];
```

Exceptions héritées de la maquette : `$yearsOfActivity` (calculé depuis la
date de fondation `config('oaat.founded_at')`) et `stat_zones` du `Setting` —
à éviter pour du neuf.

---

## 10. Héro et partials partagés

### `_hero_simple` (pages internes)

Variables : `$page` (Page CMS), `$crumb` (libellé du fil d'Ariane), `$stats`
(`[['valeur' => int, 'fr' => ..., 'en' => ...], ...]`), `$locale`, `$t`.
Le fond = image `hero[0]` (conversion `banner`), le titre = `title`, le
sous-titre = extrait du `body`. **100 % CMS.** Utilisé par `projets-index`,
`organisation` et toutes les pages internes.

### `_hero_carrousel` (uniquement l'accueil)

3 diapos, page `accueil`.

### `_carte_projet` (la carte projet canonique)

Carte **100 % textuelle** (plus aucune image ni SVG — décision du 03/11/2026) :
le badge de statut (« À financer / En cours / Réalisé ») vit dans la ligne meta
(année + domaine), en tête de contenu.

Variables documentées en tête : `$projet` (avec `domain` et `partners`
chargés), `$locale`, `$t`. 6 cellules fixes (`Budget`, `Durée`,
`Bénéficiaires`, `Bailleurs`, `Partenaires de mise en œuvre`, `Statut`) —
chacune = un **label de modèle**, valeur « — » si absente. Bouton →
`projets.show`.

### `pages/domaines-index` — la page hub (référence)

Page longue **assumée** (9 sections de domaine assemblées inline) : toute la
logique vit dans `DomaineController@index` (structure `$sections` prête à
afficher, compteurs en SQL — §9). La vue ne garde que des helpers de
présentation lisant la config :

```php
$railLabel = fn($d) => config('oaat.domaine_page.rail.'.$d->slug) ?: …;
$icone     = fn($d) => (string) config('oaat.domaine_page.icons.'.$d->slug);
$teinte    = fn($d) => (int) config('oaat.domaine_page.tints.'.$d->slug);
```

Conventions posées par cette page (à réutiliser) :

- **Illustration de section = fond CSS + vrai HTML, jamais de texte dans un
  SVG.** Le bandeau est un `div.relative` avec `background-image:
  linear-gradient(to bottom right, hsl(teinte 45% 26%), hsl(teinte 50% 44%))`
  (les 2 teintes de la config) ; l'objectif est un `<p>` HTML par-dessus
  (`relative max-w-*`) → retour à la ligne automatique à chaque breakpoint.
  Décoration éventuelle = SVG `aria-hidden` + `pointer-events-none`, sans texte.
- **Champ éventuellement vide** : `@if ($sec->objectives !== '')` (le contrôleur
  renvoie `''` si absent) — repli possible sur `$sec->intro`.
- **Lien hub → fiche** : CTA dans la colonne gauche **sticky**
  (`lg:sticky lg:top-40`), en bas du résumé →
  `route('domaines.show', [$locale, $sec->domaine->slug])`. Bouton `bg-lake`
  pleine largeur, `aria-label` incluant `$sec->nom` (9 liens visibles
  identiques → nom accessible distinct).

---

## 11. Page CMS & SEO — `app/Models/Page.php`

- `SYSTEM_SLUGS = ['accueil', 'organisation', 'domaines', 'partenaires',
  'actualites', 'documents']` → suppression interdite (`isSystem()` +
  écouteur `deleting` dans `booted()`). **Dette connue : `projets` manque dans
  cette liste**, alors que le seeder et l'amorçage créent bien cette page.
- `seoTitle(string $locale)`, `seoDescription(string $locale)` — replis sur
  `title` / **premier paragraphe** du `body` (via `introText()`, 155 caractères).
  Une page riche commence par un `<h2>` : partir du corps entier produirait une
  description qui commence par un titre.
- `introText(string $locale)` — premier `<p>` du `body`, sans balises. Sert de
  sous-titre au hero (`_hero_simple`) et d'encadré « À propos » des actualités.
- Helpers par bloc éditorial (`timelineFor`, `recognitionsFor`, `zonesFor`,
  `competencesFor`) : **repli FR** + retour d'un tableau typé :

```php
$values = $this->getTranslation('competences', $locale) ?? [];
if ($values === [] || ! is_array($values)) {
    $values = $this->getTranslation('competences', 'fr') ?? [];
}
return array_values(array_filter(is_array($values) ? $values : [],
    fn ($item) => is_array($item)));
```

- Helpers de texte riche (`bodyFor`, `visionFor`, `missionFor`) : même repli FR
  via `htmlFor()`, mais retour d'une **chaîne HTML** rendue avec `{!! !!}`.
- Colonnes éditoriales : `title`, `body`, `meta_title`, `meta_description`,
  `timeline`, `recognitions`, `zones`, `vision`, `mission`, `competences`
  (Repeaters / RichEditor Filament).
- **Présentation d'une page riche** : le HTML du `body` est injecté dans un
  conteneur qui porte les styles de la maquette en variantes Tailwind, sans
  balisage dans le Blade (même technique que `pages/actualites-show.blade.php`) :

```blade
<div class="[&>h2]:font-serif [&>h2]:text-4xl [&>p]:mt-6 [&>p]:text-lg [&>ul]:mt-8">
    {!! $presentation !!}
</div>
```

- Les contrôleurs récupèrent la page par slug :
  `Page::query()->where('slug', 'domaines')->first()`.
- Ces pages sont amorcées par le provisioner (§20) : leur existence est un
  invariant, `/organisation` peut donc légitimement appeler `firstOrFail()`.

---

## 12. Config `config/oaat.php`

Ce qui est **figé par le design** va dans la config ; ce qui est **éditorial**
va en base. Exemples présents :

```php
'projects' => [
    'experience_count' => 4,   // blocs « Expérience comparable »
    'related_count'    => 3,   // et « Autres projets » de la fiche projet
],
'domaine_page' => [
    'tints' => [/* teinte HSL par slug de domaine */],
    'rail'  => [/* libellés courts de la barre de navigation interne */],
    'icons' => [/* SVG 24×24 de chaque domaine */],
],
```

Décision du 31/10/2026 (Option B) : **teintes, icônes et libellés courts de la
page domaines = données de config, pas de base.**

---

## 13. Seeders — ordre et dépendances

`database/seeders/DatabaseSeeder.php` exécute dans l'ordre des dépendances :
settings → pages → membres → **partenaires → domaines → projets** (pivot
`project_partner`) → actualités → documents → albums → admin.

**Ces seeders sont des données de démonstration : développement et CI
uniquement.** `PageSeeder` écrit en `updateOrCreate()` et `AdminUserSeeder`
réinitialise le mot de passe : lancés sur une base de production, ils
écraseraient le contenu éditorial et rouvriraient un accès connu. En
déploiement, l'amorçage se fait par le provisioner idempotent (§20).

`AlbumSeeder` est **idempotent** : il ne crée rien si un album existe déjà
(slug unique `album-de-demonstration`).

---

## 14. Tests — patterns

### Réaliste (page HTTP) — `tests/Feature/ContactPageTest.php`

```php
$this->get('/fr/contact?objet=f')->assertOk()->getContent();
$this->assertStringContainsString('value="f" selected', $fr);
```

### Sans vue (mock du contrat `View`) — `tests/Feature/ProjetIndexTest.php`

Quand on teste la **logique du contrôleur** sans que la vue n'existe (ou sans
l'afficher), on mocke `Illuminate\Contracts\View\Factory` pour capturer les
données passées au rendu :

```php
$captured = null;
$this->mock(ViewFactory::class, function ($mock) use (&$captured) {
    $mock->shouldReceive('make')
        ->with('pages.projets-index', Mockery::capture($captured), Mockery::any())
        ->andReturn($this->fakeView());
    $mock->shouldReceive('share')->andReturnNull();   // SetLocale
});
$this->get('/fr/projets')->assertOk();
```

Fichiers types : `tests/Feature/*.php`, un test par page / par ressource
Filament (`*ResourceTest`). Seuil : chaque nouvelle page a son test.

---

## 15. Contrôleurs — squelette type

```php
namespace App\Http\Controllers\Public;

class XxxController
{
    public function index(string $locale): mixed
    {
        // 1. Données de base (Settings, Page CMS, collections)
        $settings = Setting::current();
        $page = Page::query()->where('slug', 'xxx')->first();

        // 2. Logique (filtres, tris, comptages, tableaux annotés)
        //    — jamais dans la vue —

        // 3. Rendu avec toutes les variables prêtes
        return view('pages.xxx', compact('…', 'locale'));
    }
}
```

`Setting::current()` = premier enregistrement (pattern singleton).

---


## 18. Découvertes & contournements

### 18.1 — Lecture de fichiers longs via `node -e`
Quand `read_files` échoue (timeout), utiliser un one-liner PowerShell encapsulé dans `node -e` :
```powershell
node -e "const fs=require('fs'); console.log(fs.readFileSync('chemin','utf8'));"
```

### 18.2 — Échappement PowerShell
- Utiliser `const` en JS, pas de `$var` dans la chaîne PowerShell
- Les guillemets doubles `"` sont OK pour `node -e "..."`
- Ne pas utiliser `||` en PowerShell ; préférer `;` pour séquencer

### 18.3 — Édition de fichiers volumineux
Si `editor` time out, découper en remplacement de plus petits blocs de texte avec `old_text` / `new_text`.

### 18.4 — Nom des enum de catégorie
Les enums de catégorie suivent la convention `{Entite}Category` et implémentent **trois** contrats : `HasLabel`, `HasColor` et `getLabelFor(string $locale): string` (pattern calqué sur `ActualityCategory`).
---

## 19. Règles d'intégration dans les vues

### §19.1 — Ne jamais toucher au design/front-end dans les vues
Lors de l'implémentation de la logique dans les fichiers Blade (remplacement de valeurs en dur par des variables, introduction de boucles `@foreach`, etc.), **ne modifier aucune classe CSS, aucun style, aucun id, aucun attribut de données (`data-*`), aucune structure HTML existante**. Seule la logique PHP/Blade change. Le designer/front-end repassera plus tard sur l'apparence.

### §19.2 — Le site doit être prêt pour la production
Toute donnée affichée doit avoir un **fallback** (`?? 0`, `?? '—'`, `?? ''`) pour ne jamais planter en production. Les boucles sur des collections vides doivent être gérées (`@if(...)` ou `?? []`). Les traductions (`$t('fr', 'en')`) sont obligatoires pour tout texte visible.

### §19.3 — Pagination : toujours dynamique
Le nombre de pages et les boutons `.pn` sont calculés depuis le compteur total (`$compteurs['total']`) et le `per_page` défini en config (`config('oaat.partenaires.per_page', 2)`). Aucun nombre de pages en dur.

### §19.4 — Attributs `data-en` : ne pas en ajouter
Les attributs `data-en` (traduction inline JavaScript) sont interdits sur le nouveau code (§17.2). Les `data-en` existants dans le HTML d'origine sont conservés pour la compatibilité JS, mais toute nouvelle traduction utilise `$t('fr', 'en')`.

---

## 20. Pages système — squelette structurel ≠ contenu client

Trois natures de données, trois mécanismes à ne jamais confondre :

- **Schéma** (colonnes de `pages`) → migrations. Jamais de contenu.
- **Squelette** (identité d'une page : `slug`, `title`, `meta_title`,
  `meta_description`, au plus une phrase de rôle) → provisioner idempotent
  `firstOrCreate`. **Jamais d'écrasement.**
- **Contenu client** (corps riche de Organisation, `vision`, `mission`,
  `timeline`, `recognitions`, `zones`, `competences`) →
  `database/data/client/pages.json`, appliqué par `oaat:import-client`
  (remplissage seul-si-vide, §21).
- **Démonstration** (albums, projets fictifs, admin de test) → seeders, en
  développement et en CI uniquement (§13).

Règle de tri, sans exception : une donnée qui répond à « qu'est-ce qui est vrai
pour **ce client** ? » (numéro d'agrément, nom du fondateur, nombre de zones,
phrase de vision) est un **contenu d'import**. Une donnée qui répond à
« qu'est-ce qu'une page de ce site ? » (adresse, titre, rôle, SEO) est du
**squelette**.

| Clé | `SystemPages` (squelette) | `pages.json` (import) |
|---|---|---|
| `slug`, `title` | oui | **ignoré** (identité verrouillée) |
| `meta_title`, `meta_description` | oui | **ignoré** |
| `body` (une phrase de rôle) | oui pour les pages de liste | — |
| `body` (présentation riche) | **non** — `organisation` : vide | oui |
| `vision`, `mission` | **non** | oui |
| `timeline`, `recognitions`, `zones` | **non** | oui |
| `competences` | **non** | oui |

**Pourquoi le squelette est-il write-once ?** `firstOrCreate` n'écrit qu'une
fois : un fait client placé dans `SystemPages` n'aurait **aucun effet** sur une
base déjà déployée — corriger le code ne corrigerait pas la donnée, et il
faudrait passer par un seeder destructif. Un fait révisable doit donc vivre
dans un canal révisable : le JSON d'import.

Invariant conservé : `php artisan migrate` seul produit un site dont toutes les
routes adossées à une page répondent ; les sections éditoriales vides ne sont
simplement pas rendues. Le contenu complet s'obtient par `oaat:import-client`.

Fichiers :

- `App\Support\Pages\SystemPages` — **source unique du squelette** des 7 pages
  (accueil, organisation, projets, domaines, partenaires, actualites,
  documents). Ne jamais y remettre de fait client : un test le refuse
  (`test_le_squelette_ne_contient_que_des_cles_de_structure`).
- `App\Support\Pages\SystemPageProvisioner` — `provision()` (`firstOrCreate`,
  rapport `created`/`kept`) et `missing()` (audit, aucune écriture).
- `database/migrations/2026_12_16_000000_provision_system_pages.php` — `up()`
  appelle le provisioner ; `down()` **ne fait rien volontairement** : un
  rollback ne doit jamais supprimer une page ni son contenu.
- `App\Console\Commands\ProvisionSystemPagesCommand` — `oaat:pages provision`
  (idempotent, non destructif, donc sans confirmation) et `oaat:pages check`
  (échoue si une page manque ; signale sans échouer les pages sans aucun
  contenu éditorial, indice d'un import non appliqué).
  Enregistrée via `->withCommands()` dans `bootstrap/app.php`.
- `Database\Seeders\PageSeeder` — squelette en `updateOrCreate()` puis import
  du contenu client (dev/CI seulement), pour que `migrate:fresh --seed` reste
  complet.

Déploiement : `php artisan migrate --force`, `oaat:pages provision`, puis
`oaat:import-client` (§21). **Jamais `migrate --seed` ni `db:seed` en
production.**

Couverture : `tests/Feature/SystemPageProvisionTest.php` — 200 en FR et EN
après migrations seules, **aucun fait client** dans le squelette, clés de
structure uniquement, non-écrasement d'un contenu édité, idempotence de la
commande, refus d'une action inconnue, rollback non destructif, source unique
partagée avec le seeder.

## 21. Import du contenu client — `oaat:import-client`

**Périmètre** : `pages`, `settings`, `team`, `partners`, `domains`,
`projects` (+ table pivot `project_partner`), `actualities`, `documents`
(métadonnées **et** binaires du sous-répertoire `documents/`).
Hors périmètre assumé : `albums` — une galerie n'existe pas sans ses photos,
et l'import ne fabrique pas de galerie depuis un JSON.

### Contrat JSON (`database/data/client/*.json`)

- Versionné, généré par `oaat:export-client`, **jamais recopié à la main**.
- Fichier absent = section ignorée (un client peut ne livrer que `pages.json`).
- `_readme` (clé ou premier enregistrement) : métadonnée ignorée.
- Clé d'idempotence par enregistrement : `pages.slug`, `domains.slug`,
  `projects.slug`, `actualities.slug`, `partners.name`, `team.name`,
  `documents.title.fr` ; `settings` est un singleton (une seule ligne).
- Traduction = `{ "fr": …, "en": … }`, **`fr` obligatoire** (repli du site),
  locales vides retirées avant écriture. Listes traduites : `addresses`,
  `interventions`, `formations`.
- Interdits absolus : `id`, `domain_id`, `created_at`, `updated_at`.
  `published_at` reste éditorial et autorisé.
- `projects.domain` = **slug** du domaine ;
  `projects.partners` = `{ "Nom du partenaire": "funder" | "implementer" | null }`.
- Dates `YYYY-MM-DD` (`published_at` : `YYYY-MM-DD HH:MM:SS`).
- `documents.file` = nom **simple** de fichier, relatif au sous-répertoire
  `documents/` du lot (PDF, Word ou Excel, 20 Mo maximum : miroir des
  `acceptedFileTypes` de `DocumentForm`). Il est **facultatif** : un document
  sans fichier reste un brouillon de catalogue. `published_at` absent =
  brouillon, invisible sur le site public.

### Garanties de l'importeur

- Deux phases : (A) lecture + validation **intégrale** sans écriture, puis
  (B) une seule transaction (`--dry-run` la rejoue puis l'annule).
- **Jamais `updateOrCreate`** : une ligne absente est créée ; une ligne
  existante ne voit que ses **champs vides** remplis (par champ et par langue).
  `updated_at` ne bouge que si une écriture a réellement eu lieu.
- Un domaine ou un partenaire cité peut être livré par le **même lot** (écrit
  avant les projets) ; s'il n'existe ni en base ni dans le JSON livré, l'import
  lève **avant** toute écriture : aucun projet, aucun pivot n'est écrit.
- Une ligne pivot existante n'est jamais modifiée : le rôle saisi par le client
  reste ; un rôle `null` est accepté (colonne nullable).
- Les binaires de `documents/` sont validés en phase A (nom simple, aucun
  `..`, extension autorisée, taille, existence), puis attachés **une seule
  fois** : à la création, ou si le document n'a pas encore de pièce jointe.
  Une version téléversée dans Filament n'est **jamais** remplacée.
- `--dry-run` n'écrit ni ligne ni fichier ; une erreur en phase B supprime les
  médias créés depuis le début de l'exécution (aucun fichier orphelin).
- Aucun autre média n'est écrit : les couvertures/photos restent à charger
  dans l'admin.
- Manifeste (`ImportManifest`) : empreinte SHA-256 des `*.json` **et des
  binaires** de `documents/` (nom + taille : un PDF remplacé rejoue l'import) ;
  skip seulement si l'empreinte correspond **et** que le contenu est présent en
  base (`missingTargets()` regarde les champs éditoriaux vides des pages, le
  nombre de lignes métier et les titres de documents livrés, pas seulement
  l'existence des pages). `--force` rejoue — rejouer reste non destructif.

### Commandes

- `oaat:import-client {--dry-run} {--force} {--path=}`
- `oaat:export-client {--path=} {--pages} {--section=} {--with-files}` :
  sérialise les 8 sections, écriture atomique (`.tmp` + `rename`), ni `id`, ni
  `domain_id`, ni `*_at` (sauf `published_at`). `--with-files` recopie les
  binaires des documents dans `documents/` : le lot exporté est réimportable
  tel quel.
- `Database\Seeders\ImportClientSeeder` : même service, pour
  `migrate:fresh --seed` en local. **Jamais branché sur `DatabaseSeeder`**,
  jamais en production.

### Runbook de mise en production

`composer install --no-dev` (Filament est en `require` → publie aussi les
assets Filament via `filament:upgrade`) → `npm ci && npm run build` (Tailwind
local, **aucun CDN**) → `storage:link` → `migrate --force` →
`oaat:pages provision` → `oaat:admin` → `oaat:import-client --dry-run`
(relire les compteurs) → `oaat:import-client` → `oaat:pages check`.
Jamais `migrate --seed`, `db:seed`, `migrate:fresh`, `db:wipe`.

Interdits : élargir un `*_FIELDS` sans test ; laisser l'import écrire une clé
d'identité ou une clé étrangère ; faire lire les tests depuis
`database/data/client` (fixtures : `tests/Fixtures/client`).

Couverture : `PageContentImportTest` (pages : remplissage, non-écrasement avec
`updated_at` figé, langue manquante, idempotence, slug inconnu, simulation,
page complète après migration + import) ; `ImportClientContentTest` (les 6
sections métier : création, traductions, non-écrasement, domaine/partenaire
introuvable ⇒ zéro écriture, rôles pivot relus, `null`, simulation, manifeste,
`--force`, clés interdites) ; `ImportDocumentsTest` (documents : création +
média attaché, brouillon sans fichier, non-remplacement d'une pièce jointe
validée, simulation sans ligne ni fichier, fichier absent / extension refusée /
chemin relatif / titre dupliqué / `title.fr` manquant ⇒ zéro écriture, export
`--with-files` → purge → import à l'identique) ; `ClientContentRoundTripTest`
(export → purge → import à l'identique, contrat JSON sans identifiant ni
horodatage).

## 22. Recherche `LIKE` sur une colonne JSON — `App\Support\Search\JsonSearch`

`where('title->fr', 'like', '%…%')` compile en `JSON_UNQUOTE(JSON_EXTRACT(…))`
sur MySQL : cette expression porte la collation **`utf8mb4_bin`**, donc `LIKE`
y est sensible à la casse et aux accents. Chercher « catalogue » ne trouvait
pas « Catalogue des projets » (recherche publique `/projets` et 14 colonnes
`searchable` de Filament).

- Toute recherche sur une colonne JSON (`title`, `name`, `description`, `role`,
  `objectives`…) passe par `JsonSearch::where($query, $column, $locale, $search)`
  ou `JsonSearch::orWhere(...)`, qui force `utf8mb4_unicode_ci` sur MySQL et
  `lower()` sur SQLite.
- Les colonnes texte simples (`city`, `country`) gardent
  `where('city', 'like', …)` / `->searchable()` : leur collation de colonne est
  déjà insensible à la casse.
- Ne jamais réintroduire `->searchable()` nu sur une colonne JSON, ni
  `->where('col->fr', 'like', …)` dans un contrôleur : c'est précisément le
  piège que ce helper neutralise.
