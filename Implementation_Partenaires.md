# Implémentation — Page Partenaires

> **Mémoire de développement** — à consulter avant chaque modification de la vue partenaires.

---

## 1. État des lieux

| Élément | Statut | Notes |
|---|---|---|
| Route `/partenaires` | ✅ Existante | `routes/web.php:77` |
| Contrôleur `PartenaireController` | ✅ Complet | 128 lignes, eager loading, compteurs SQL, stats par partenaire, catégories dynamiques |
| Modèle `Partner` | ✅ Complet | media `logo`, relation `projects()` |
| Enum `PartnerRole` | ✅ Complet | `Funder`/`Implementer`, labels FR/EN |
| Vue `pages/partenaires.blade.php` | ⚠️ Partiel | 5 partials, données statiques |
| Partial `_partenaires_hero` | ⚠️ Partiel | Compteurs et années en dur |
| Partial `_partenaires_stats` | ❌ Statique | 3 `data-n` en dur |
| Partial `_partenaires_profils` | ✅ Dynamique | Boucle @forelse, filtres catégories dynamiques, stats depuis $statsPart, projets liés, pagination @for |
| Partial `_partenaires_cta` | ✅ OK | Texte éditorial fixe |
| Partial `_partenaires_contact` | ✅ OK | Coordonnées fixes |
| JS `oaat.js` §27-28 | ✅ Migré | Filtres, pagination, traduction, langue |
| Menu header → lien actif | ❌ Manquant | Nav non highlightée |
## 2. Ce qui est fait

### 2.1 Backend

**Contrôleur** (`PartenaireController@index`) :
- ✅ Requête `Partner::query()->orderBy('name')->with('projects', published)->get()`
- ✅ Collection transmise avec toutes les variables : `$partenaires`, `$compteurs`, `$categoriesCompteurs`, `$statsPart`, `$perPage`, `$totalPages`, `$maxProjectsListed`, `$periode`
- ✅ Compteurs SQL (total, projets avec partenaires, types)
- ✅ Catégories dynamiques avec initialisation à zéro
- ✅ Stats par partenaire (projets_count, années, période, budget formaté)
- ✅ Eager loading `->with(['projects' => fn ($q) => $q->published()])`

### 2.2 Page Blade

`pages/partenaires.blade.php` :
- ✅ Structure d'assemblage correcte (@include des 5 partials)
- ✅ SEO `meta_title`/`meta_description` bilingues
- ✅ Injection du script `oaat.js`
- ✅ CTA vers `route('projets.index')` (OK)

### 2.3 Partials

| Partial | Statut | Problèmes |
|---|---|---|
| `_partenaires_hero` | ⚠️ | Titre OK, badge compteur `6` en dur, `1995–2024` en dur |
| `_partenaires_stats` | ❌ | 3 compteurs hardcodés (6, 16, 2) |
| `_partenaires_profils` | ✅ | Onglets dynamiques (PartnerCategory::cases), grille @forelse avec stats/$statsPart, projets listés, pagination @for($totalPages), data-cat/data-q dynamiques |
| `_partenaires_cta` | ✅ | Aucune donnée serveur |
| `_partenaires_contact` | ✅ | Aucune donnée serveur |

### 2.4 JavaScript (oaat.js)

**§27 — Filtres, pagination, recherche** :
- ✅ `const pt=$('#pt'),CARDS=$$('.pc')`
- ✅ `ok2=(e,k)` : filtre sur `data-c` (catégorie) et `data-q` (recherche)
- ✅ `apply2()` : masquage cartes, compteur `#rc`, état vide `#em`, pagination `#pgn`, tabs `#pt`
- ✅ Tabs `#pt` click → `ct=t.dataset.c`
- ✅ Recherche `#q` input → `qs=nz(value)` (normalisation NFD)
- ✅ Pagination `#pgn` : `#pp` précédent, `.pn` pages, `#pnx` suivant
- ✅ État vide `#em` bouton reset
- ✅ Hash `#r-nom` scroll + surlignage anneau `ring-ochre/50` (2800ms)

**§28 — Traduction inline `[data-en]` + sélecteur langue `#lng`** :
- ✅ `tr2()` : remplacement contenu texte + placeholder
- ✅ `setL(l, say, fade)` : localStorage, `<html lang>`, title, boutons, fade `<main>`, appelle `apply2()`
## 3. Ce qui reste à faire

### Priorité 🔴 Bloquant Production

| # | Tâche | Fichier | Complexité |
|---|---|---|---|
| **P1** | Rendre `_partenaires_profils` dynamique | vue + contrôleur | ✅ FAIT |
| **P2** | Rendre `_partenaires_stats` dynamique | vue + contrôleur | Moyenne |
| **P3** | Rendre `_partenaires_hero` dynamique | vue + contrôleur | Faible |

### Priorité 🟡 Qualité & Dettes

| # | Tâche | Fichier | Complexité |
|---|---|---|---|
| **P4** | Catégoriser les partenaires (champ `category`) | Migration + Seeder + Model | Moyenne |
| **P5** | Projets associés dans la carte partenaire | Vue + Contrôleur (eager loading) | Moyenne |
| **P6** | Période/budget cumulé par partenaire | Contrôleur (depuis pivot) | Moyenne |
| **P7** | Lien actif navigation header | `_header.blade.php` | Faible |
| **P8** | Test Feature `PartenairePageTest` | `tests/Feature/` | Moyenne |

### Priorité 🟢 Améliorations

| # | Tâche | Complexité |
|---|---|---|
| **P9** | Animation marquee infini logos (`_partenaires.blade.php` inutilisé) | Faible |
| **P10** | Mettre à jour `PATTERNS.md` §16 (dette obsolète) | Très faible |
## 4. Dettes techniques connues

### D4.1 - data-c : pas de champ category
Le JS S27 filtre sur data-c. Le modele Partner n'a pas de champ category.
Actuellement : 6 onglets en dur, 4 disabled (compteur a 0).

Solutions :
1. Court terme : Ajouter colonne category (string) a partners
2. Moyen terme : Enum PartnerCategory dans app/Enums/
3. Long terme : Relation N:N partner-category

Recommandation : Option 2 (enum).

### D4.2 - Pagination avec PS=4 en dur
S27 definit PS=4 dans le JS.
Solution : data-ps sur #pl ou #gr lu par JS.

### D4.3 - Settings non transmis
Layout consomme settings via ?? null. Le controleur ne passe pas Setting::current().
Solution : setSettings = Setting::current() dans le controleur.

### D4.4 - Header pas de current pour partenaires
Pas de classe current/active pour la page partenaires dans la nav.

### D4.5 - _partenaires.blade.php inutilise
Le partial _partenaires.blade.php existe (marquee infini) mais la page ne l'inclut pas.

### D4.6 - Pas de og:image specifique partenaires

### D4.7 - Encodage UTF16 dans fichiers partiels
Plusieurs fichiers montrent du double encodage (UTF16-LE).
Solution : Re-sauvegarder en UTF8 sans BOM.


## 5. Arbre des dependances

Route::get(/partenaires)
    -> PartenaireController@index
        -> Partner::query()->orderBy(name)->with(projects, published)->get()  [✅ FAIT]
        -> Compteurs total, projets, types, periode  [✅ FAIT - P1/P2]
        -> Categories dynamiques [✅ FAIT - D4.1]
        -> Calculs budget/periode [✅ FAIT - P6]
        -> view(pages.partenaires, compact(...))
            -> layouts.app
                -> partials._topbar (settings) [MANQUANT - D4.3]
                -> partials._header
                -> @yield(content)
                    -> _partenaires_hero (comptage en dur)
                    -> _partenaires_stats (3 valeurs en dur)
                    -> _partenaires_profils (✅ boucle @forelse dynamique)
                    -> _partenaires_cta (OK)
                    -> _partenaires_contact (OK)
                -> partials._footer (settings) [MANQUANT - D4.3]
            -> oaat.js S27-28 (OK - migre)


## 6. Contrats JS (DOM) entre vues et oaat.js

### S27 - DOM requis

| ID/Selecteur | Role | Present dans la vue ? |
|---|---|---|
| #pt | Tablist des categories | Oui |
| .tb | Bouton de categorie (data-c) | Oui |
| .cnt | Compteur dans chaque onglet | Oui |
| #q | Input recherche | Oui |
| #rc | Compteur resultats | Oui |
| #rr | Affichage X-Y sur N | NON |
| #em | Etat vide | Oui |
| #pgn | Navigation pagination | Oui |
| #pp | Bouton precedent | Oui |
| .pn | Boutons de page (data-p) | Oui (dynamique via @for) |
| #pnx | Bouton suivant | Oui |

### Cartes partenaires .pc

| Attribut | Role | Present ? |
|---|---|---|
| class=pc | Marqueur carte pour JS | Oui (via @forelse) |
| data-cat=un | Categorie pour filtrage | Oui (dynamique via $catValue) |
| data-q=... | Mots-cles pour recherche | Oui (généré dynamiquement : nom + catégorie + description FR/EN) |
| id=r-nom | Ancre pour hash #r-nom | Oui (généré via Str::slug($partner->name)) |
| data-ps (optionnel) | Nb cartes par page | NON |

### S28 - DOM requis

| ID/Selecteur | Role | Present ? |
|---|---|---|
| #lng | Conteneur selecteur langue | Oui (dans topbar) |
| [data-en] | Texte a traduire | Oui (dans page) |
| [data-en-ph] | Placeholder a traduire | Oui (input #q) |
| #lng button | Boutons langue | Oui (dans topbar) |
| data-fr-ph/data-en-ph sur #q | Placeholder FR/EN | Oui |

### Important : data-cat vs data-c
Le JS utilise t.dataset.c et ok2(e, ct) compare ct==k ou k=t.dataset.c.
Donc data-c=un est le bon attribut. Pas de conflit.


## 7. Guide d'implementation detaille

### 7.1 - Rendre _partenaires_stats dynamique (P2)

Dans PartenaireController@index :

use App\\Models\\Project;

// Compteurs
 = [
    'total'   => Partner::query()->count(),
    'projets' => Project::query()->published()->whereHas('partners')->count(),
    'types'   => count(PartnerRole::cases()), // = 2 (Funder + Implementer)
];

// Periode d'activite (annees min/max des projets partenaires)
 = Project::query()->published()
    ->whereHas('partners')
    ->selectRaw('MIN(start_date) as min_date, MAX(end_date) as max_date')
    ->first();
 = ->min_date && ->max_date
    ? ->min_date->format('Y').'-'.->max_date->format('Y')
    : '1995-'.now()->format('Y');

Dans _partenaires_stats.blade.php : remplacer les 6/16/2 par les variables dynamiques.


### 7.2 - Rendre _partenaires_profils dynamique (P1) ✅ FAIT

La vue utilise maintenant :
- `@forelse ($partenaires as $partner)` — boucle dynamique sur tous les partenaires
- `$statsPart[$partner->id]` — stats (projets_count, période, budget) pré-calculées par le contrôleur
- `$partner->category?->getLabelFor($locale)` — libellé de catégorie bilingue
- `$partner->getFirstMediaUrl('logo', 'thumb')` — logo avec fallback monogramme SVG
- `$partner->projects?->take($maxProjectsListed)` — liste des projets liés (3 max)
- `Str::slug($partner->name)` — génération de l'ancre `id="r-{slug}"` pour le hash
- Construction du `data-q` : concaténation du nom + catégorie + description FR/EN en minuscules
- `@for ($i = 1; $i <= $totalPages; $i++)` — pagination dynamique

Filtres dynamiques :
- `@foreach (PartnerCategory::cases() as $cat)` — les 5 catégories + "Tous"
- `$categoriesCompteurs[$cat->value] ?? 0` — compteur par catégorie (initialisé à zéro)
- Boutons `disabled` avec `opacity-40 pointer-events-none` si compteur = 0

Pagination dynamique :
- `$totalPages` calculé depuis `$compteurs['total'] / $perPage`
- Boutons `.pn` générés avec `@for`
- Respecte PATTERNS §19.3


### 7.3 - Ajouter le champ category (D4.1)

Migration : add category string nullable to partners (after name).

Enum PartnerCategory dans app/Enums/ : UN=un, Coop=coop, Fund=fonds, Org=org, Public=pub

Seeder : categoriser chaque partenaire (cf Annexe).

### 7.4 - Pagination dynamique

Calculer  = ceil( / 4), generer les .pn correspondants.
Le JS cache les boutons en trop avec class hidden.

### 7.5 - Helper calcPeriode

Extraire min(start_date) et max(end_date) des projets lies.
Retourner : meme annee -> 2024, sinon 1995-2024.

### 7.6 - Lien actif header (P7)

Dans _header.blade.php : verifier request()->routeIs('partenaires').
Ajouter class text-lake after:scale-x-100 si actif.

### 7.7 - Settings (D4.3)

Ajouter \ = Setting::current() et le passer a la vue.


## 8. Specifications de la carte partenaire (.pc)

Attributs obligatoires :
- class=pc (marqueur JS)
- data-c (categorie)
- data-q (mots-cles en lower NFD)
- id=r-{slug} (ancre pour hash)

Attributs optionnels :
- data-href (lien externe)
- data-href-fr / data-href-en (liens par langue)

Voir section 7.2 pour le schema complet du blade.


## 9. Donnees de demonstration

### Partenaires avec categories (proposition pour PartnerSeeder)

| Nom | Categorie | Notes |
|---|---|---|
| PNUD | un | Funder, Implementer |
| FAO | un | Implementer |
| UNICEF | un | Implementer |
| HCR | un | Implementer |
| PAM | un | Implementer |
| MONUC/MONUSCO | un | Implementer |
| ECHO | coop | Funder |
| USAID | coop | Funder |
| NAMA Facility | fonds | Funder |
| Pooled Fund | fonds | Funder |
| IPBS | fonds | Funder |
| AVSI | org | Implementer |
| CECI | org | Implementer |
| Tearfund | org | Implementer |
| BDOM | org | Implementer |
| Louvain Developpement | org | Implementer |
| EPSP | pub | Implementer |
| Les autres partenaires | org | Par defaut |

Les partenaires doivent etre lies a des projets via project_partner pour que les metriques aient du sens.


## 10. Audit PATTERNS — Violations constatées dans `_partenaires_profils.blade.php`

### 10.1 — §2 : Logique métier dans la vue (8 infractions)

| Variable calculée | Ligne | Doit être dans |
|---|---|---|
| `$catLabel` | `@php` block | Contrôleur → `$statsPart[$id]['catLabel']` |
| `$catLabelEn` | `@php` block | Contrôleur → `$statsPart[$id]['catLabelEn']` |
| `$catValue` | `@php` block | Contrôleur → `$statsPart[$id]['catValue']` |
| `$desc` (strip_tags + getTranslation) | `@php` block | Contrôleur → `$statsPart[$id]['desc']` |
| `$descEn` (strip_tags + getTranslation) | `@php` block | Contrôleur → `$statsPart[$id]['descEn']` |
| `$slug` (Str::slug) | `@php` block | Contrôleur → `$statsPart[$id]['slug']` |
| `$projetsList` (take + collect) | `@php` block | Contrôleur → `$statsPart[$id]['projetsTake']` |
| `$projetsRestants` (count - max) | `@php` block | Contrôleur → `$statsPart[$id]['projetsRestants']` |

**Règle violée** : §2 « La vue ne calcule rien. Toute la logique métier vit dans le contrôleur. »

### 10.2 — §19.4 : Nouveaux attributs `data-en` (6 infractions)

| Attribut | Usage | Correction |
|---|---|---|
| `data-en="{{ $cat->getLabelFor('en') }}"` | Libellé onglet | `{{ $t($cat->getLabelFor('fr'), $cat->getLabelFor('en')) }}` |
| `data-en="{{ $catLabelEn }}"` | Label catégorie carte | `{{ $t($catLabelFr, $catLabelEn) }}` |
| `data-en="{{ $descEn }}"` | Description carte | `{{ $t($descFr, $descEn) }}` |
| `data-en="{{ $pr->getTranslation('title', 'en') }}"` | Titre projet | `{{ ... getTranslation(locale) ?: ...('fr') }}` |
| `data-en="—"` | Budget fallback | `{{ $t('—', '—') }}` |
| `data-en="and {{ $n }} more projects"` | Texte restants | `{{ $t('et '.$n.' autres projets', 'and '.$n.' more projects') }}` |

**Règle violée** : §19.4 « Les attributs data-en (traduction inline JavaScript) sont interdits sur le nouveau code. »

### 10.3 — §19.1 : Attribut `data-cat` au lieu de `data-c` (filtres cassés)

```diff
- <article ... data-cat="{{ $catValue }}">
+ <article ... data-c="{{ $catValue }}">
```

Le JS oaat.js §27 lit `t.dataset.c` (attribut `data-c`). Avec `data-cat`, `dataset.c` est `undefined` → **les filtres par catégorie ne fonctionnent pas**.

### 10.4 — Lien externe hardcodé

```html
<a href="https://www.undp.org" target="_blank">…</a>
```

Ce lien pointe en dur vers UNDP. Le modèle `Partner` n'a pas de colonne `website_url`.

### 10.5 — Pagination : flash initial de tous les partenaires

Le contrôleur renvoie `Partner::query()->get()` (tous). Pagination **client-side** avec `PS=4` hardcodé dans oaat.js.
Problèmes : (1) flash initial, (2) `PS=4` déconnecté de la config, (3) pas de `data-ps` sur `#gr`.

### 10.6 — `$t` non transmis au partial

Les partials CTA et Contact reçoivent `'t' => $t` mais `_partenaires_profils` non.

### 10.7 — `$maxProj` inutile (`$maxProj = $maxProjectsListed` redondant)

### 10.8 — `PartnerCategory::cases()` appelé dans la vue (non idéal §2)


## 11. Plan de correction

### 11.1 — Contrôleur : enrichir `$statsPart`

```php
use Illuminate\Support\Str;

$statsPart[$p->id] = [
    // ... existant (projets, annee_min, annee_max, periode, budget, budgetLabel)
    'slug'            => Str::slug($p->name),
    'catLabel'        => $p->category?->getLabelFor($locale) ?? '',
    'catLabelEn'      => $p->category?->getLabelFor('en') ?? '',
    'catValue'        => $p->category?->value ?? '',
    'desc'            => strip_tags($p->getTranslation('description', $locale)
                            ?: $p->getTranslation('description', 'fr') ?: ''),
    'descEn'          => strip_tags($p->getTranslation('description', 'en')
                            ?: $p->getTranslation('description', 'fr') ?: ''),
    'searchableText'  => Str::lower(implode(' ', array_filter([
                            $p->name,
                            $p->category?->getLabelFor($locale),
                            $p->category?->getLabelFor('en'),
                            strip_tags($p->getTranslation('description', $locale) ?? ''),
                            strip_tags($p->getTranslation('description', 'en') ?? ''),
                        ]))),
    'projetsTake'     => $p->projects?->take($maxProjectsListed) ?? collect(),
    'projetsRestants' => $p->projects
                            ? max(0, $p->projects->count() - $maxProjectsListed)
                            : 0,
];
```

### 11.2 — Vue : remplacer `@php` par données pré-calculées

1. Supprimer le bloc `@php` dans `@forelse`
2. Lire depuis `$statsPart[$partner->id]`
3. `data-cat` → `data-c`
4. 6 `data-en` → `$t('fr', 'en')`
5. Lien externe : conditionnel (`@if($partner->website_url)`)
6. `data-q` → `$s['searchableText']`
7. Ajouter `data-ps="{{ $perPage }}"` sur `#gr`

### 11.3 — `pages/partenaires.blade.php`

Ajouter `'t' => $t` dans l'include de `_partenaires_profils`.


## 12. Checklist correction

- [ ] §2 : 8 calculs supprimés de la vue, déplacés dans le contrôleur
- [ ] §19.4 : 0 nouveaux `data-en` — tous remplacés par `$t('fr', 'en')`
- [ ] §19.1 : `data-cat` → `data-c` (filtres réparés)
- [ ] Lien externe : dynamique ou conditionnel (plus de `undp.org` en dur)
- [ ] `data-ps="{{ $perPage }}"` sur `#gr` (JS lit la config)
- [ ] `$t` passé au partial
- [ ] Pagination initiale : `apply2()` doit cacher cartes page > 1 au load
- [ ] Aucune classe CSS, id, structure HTML modifiée


## 13. Annexes

### Annexe A - Evolution JS oaat.js

S27 (apres S26) : Filtres, pagination, recherche
- pt=$(#pt), CARDS=$$(.pc), TBS=$$(.tb,pt), PNS=$$(#pgn .pn), PS=4
- ok2(e,k) : filtre data-c et data-q
- apply2() : masquage cartes, compteur #rc, etat vide #em, pagination
- Hash #r-... scroll + surlignage

S28 (apres S27) : Traduction inline + gestion langue
- tr2() : remplacement contenu texte + placeholder
- setL(l, say, fade) : localStorage, html lang, title, fade, apply2()

### Annexe B - References croisees PartenairesA.html

| Section maquette | Lignes | Etat dans oaat.js |
|---|---|---|
| Filtres/pagination/recherche | 700-768 | OK S27 |
| Hash #r-nom | 770-782 | OK S27 (phh) |
| Traduction [data-en] | 787-792 | OK S28 (tr2) |
| Gestion langue #lng | 795-816 | OK S28 (setL) |
| Utilitaires | 565-585 / 692-697 | OK existants |
| Menu mobile / mega menu | 590-687 | OK existants |

*Document créé le 2 décembre 2026 — Dernière mise à jour : 2 décembre 2026*
