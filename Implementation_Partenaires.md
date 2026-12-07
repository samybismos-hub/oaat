# Implémentation — Page Partenaires

> **Mémoire de développement** — à consulter avant chaque modification de la vue partenaires.

---

## 1. État des lieux

| Élément | Statut | Notes |
|---|---|---|
| Route `/partenaires` | ✅ Existante | `routes/web.php:77` |
| Contrôleur `PartenaireController` | ✅ Complet | 188 lignes, eager loading, compteurs SQL, stats par partenaire, catégories dynamiques, settings |
| Modèle `Partner` | ✅ Complet | media `logo`, relation `projects()`, attribut `category` (Enum PartnerCategory) |
| Enum `PartnerRole` | ✅ Complet | `Funder`/`Implementer`, labels FR/EN |
| Enum `PartnerCategory` | ✅ Créé | `UN`, `Coop`, `Funds`, `Org`, `Public` |
| Vue `pages/partenaires.blade.php` | ✅ Complet | 5 partials dynamiques, `$t` passé à tous les partials |
| Partial `_partenaires_hero` | ⚠️ Partiel | Badge compteur `6` et `1995–2024` en dur (mais variables disponibles) |
| Partial `_partenaires_stats` | ❌ Statique | 3 valeurs en dur (mais variables disponibles) |
| Partial `_partenaires_profils` | ✅ Propre | `data-c`, `$t`, `data-ps`, pas de `data-en`, lien site dynamique, compteurs pré-calculés |
| Partial `_partenaires_cta` | ✅ OK | Texte éditorial fixe |
| Partial `_partenaires_contact` | ✅ OK | Coordonnées fixes |
| JS `oaat.js` §27 | ✅ Migré + Corrigé | `sw()` locale, `apply2()` init, `ok2` fixé, `border-ochre`, comptage corrigé |
| JS `oaat.js` §28 | ✅ Migré | Traduction `[data-en]` + sélecteur langue `#lng` |
| Menu header → lien actif | ❌ Manquant | Nav non highlightée |
| Settings transmis à la vue | ✅ OK | `$settings` passé via `compact()` |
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
| `_partenaires_profils` | ✅ Propre | `data-c`, `$t`, `data-ps`, pas de `data-en`, lien site dynamique, slug/stats pré-calculés dans contrôleur |
| `_partenaires_cta` | ✅ | Aucune donnée serveur |
| `_partenaires_contact` | ✅ | Aucune donnée serveur |

### 2.4 JavaScript (oaat.js)

**§27 — Filtres, pagination, recherche** :
- ✅ `const pt=$('#pt'),CARDS=$$('.pc')`
- ✅ `sw()` locale (§27) pour éviter ReferenceError (était seulement dans §23)
- ✅ `ok2=(e,k)=>(!k||e.dataset.c==k)&&(!qs||(e.dataset.q||'').includes(qs))` : utilisation correcte de `e.dataset.c`
- ✅ `apply2()` : masquage cartes, compteur `#rc`, état vide `#em`, pagination `#pgn`, tabs `#pt`
- ✅ `apply2()` appelé à l'initialisation (plus de flash initial page 2+)
- ✅ Comptage onglets indépendant de `ct` (formule directe sans `ok2`)
- ✅ Style onglet actif `border-ochre text-lake` (cohérent avec `domaines-index`)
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
| **P2** | Rendre `_partenaires_stats` dynamique | `_partenaires_stats.blade.php` | Faible — variables déjà dispo, 3 valeurs à remplacer |
| **P3** | Rendre `_partenaires_hero` dynamique | `_partenaires_hero.blade.php` | Faible — badge + période déjà dans $compteurs/$periode |

### Priorité 🟡 Qualité & Dettes

| # | Tâche | Fichier | Complexité |
|---|---|---|---|
| **P4** | Catégoriser les partenaires dans le seeder (champ `category`) | `PartnerSeeder.php` | Faible — Enum existe, migration faite, seeder à mettre à jour |
| **P5** | Projets associés dans la carte partenaire | Vue + Contrôleur | ✅ FAIT — eager loading, take(maxProjectsListed), projetsRestants |
| **P6** | Période/budget cumulé par partenaire | Contrôleur | ✅ FAIT — annee_min/max, budget, budgetLabel dans $statsPart |
| **P7** | Lien actif navigation header | `_header.blade.php` | Faible |
| **P8** | PS=4 hardcodé → lire `data-ps` de `#gr` | `oaat.js:387` | ✅ FAIT (Phase 4 Documents) — `PS=Math.max(1,+((gr&&gr.dataset.ps)||4))` |
| **P9** | Test Feature `PartenairePageTest` | `tests/Feature/` | Moyenne |

### Priorité 🟢 Améliorations

| # | Tâche | Complexité |
|---|---|---|
| **P10** | Animation marquee infini logos (`_partenaires.blade.php` inutilisé) | Faible |
| **P11** | Mettre à jour `PATTERNS.md` §16 (dette obsolète) | Très faible |
## 4. Dettes techniques connues

### D4.1 - Catégories : seeder non mis à jour
Le champ `category`, l'Enum `PartnerCategory` et la migration existent. Mais le `PartnerSeeder` n'assigne pas encore de catégories aux partenaires.
**Impact** : `$p->category` est `null` → `catValue = ''` → `data-c=""` → les filtres par catégorie ne trouvent aucune carte.

### D4.2 - Pagination : JS ne lit pas `data-ps`
Le blade a `data-ps="{{ $perPage }}"` sur `#gr` (correct), mais le JS a encore `PS=4` en dur.
**Solution** : `const PS=gr?.dataset.ps||4` (lire depuis le DOM, fallback 4).

### D4.3 - Header pas de current pour partenaires
Pas de classe `current`/`active` pour la page partenaires dans la nav.

### D4.4 - _partenaires.blade.php inutilisé
Le partial `_partenaires.blade.php` existe (marquee infini logos) mais la page ne l'inclut pas.

### D4.5 - Pas de og:image specifique partenaires

### D4.6 - `$t` non passé à `_partenaires_stats` ni `_partenaires_hero`
Ces deux partials reçoivent `$locale` mais pas `$t`. Pour l'instant ça marche car ils n'affichent que des valeurs numériques.
**Solution** : Passer `'t' => $t` dans l'include de ces partials.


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
| #pt | Tablist des categories | ✅ Oui |
| .tb | Bouton de categorie (data-c) | ✅ Oui |
| .cnt | Compteur dans chaque onglet | ✅ Oui |
| #q | Input recherche | ✅ Oui |
| #rc | Compteur resultats | ✅ Oui |
| #rr | Affichage X-Y sur N | ✅ Oui |
| #em | Etat vide | ✅ Oui |
| #pgn | Navigation pagination | ✅ Oui |
| #pp | Bouton precedent | ✅ Oui |
| .pn | Boutons de page (data-p) | ✅ Oui (dynamique via @for) |
| #pnx | Bouton suivant | ✅ Oui |

### Cartes partenaires .pc

| Attribut | Role | Present ? |
|---|---|---|
| class=pc | Marqueur carte pour JS | ✅ Oui |
| data-c=… | Categorie pour filtrage | ✅ Oui (data-c, plus data-cat) |
| data-q=… | Mots-cles pour recherche | ✅ Oui (searchableText pré-calculé) |
| id=r-{slug} | Ancre pour hash #r-… | ✅ Oui (via Str::slug) |
| data-ps | Nb cartes par page | ✅ Oui (sur #gr, $perPage) |

### S28 - DOM requis

| ID/Selecteur | Role | Present ? |
|---|---|---|
| #lng | Conteneur selecteur langue | ✅ Oui (dans topbar) |
| [data-en] | Texte a traduire | ✅ 0 nouveau (compat JS existant) |
| [data-en-ph] | Placeholder a traduire | ✅ Oui (input #q) |
| #lng button | Boutons langue | ✅ Oui (dans topbar) |
| data-fr-ph/data-en-ph sur #q | Placeholder FR/EN | ✅ Oui |

### data-c obligatoire (attention : data-cat ≠ data-c)
Le JS lit `t.dataset.c` qui correspond à l'attribut **`data-c`**.
Si une carte a `data-cat` au lieu de `data-c`, `dataset.c` est `undefined` et le filtre ne la trouve jamais.
✅ Le blade actuel utilise `data-c` sur les articles.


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

### 10.1 — §2 : Logique métier dans la vue
✅ **RÉSOLU** — Les 8 calculs (slug, catLabel, catValue, desc, searchableText, projetsTake, projetsRestants) sont tous pré-calculés dans le contrôleur `$statsPart[$p->id]`. La vue ne fait qu'une affectation `$s = $statsPart[$partner->id] ?? []` puis lit les clés.

### 10.2 — §19.4 : Nouveaux attributs `data-en`
✅ **RÉSOLU** — Le blade n'utilise plus aucun `data-en` sur le contenu. Traductions via `{{ $t('fr', 'en') }}`. Seul `data-en-ph` sur l'input `#q` est conservé (requis par JS §28 pour le placeholder).

### 10.3 — §19.1 : Attribut `data-cat` au lieu de `data-c`
✅ **RÉSOLU** — Les articles utilisent `data-c="{{ $s['catValue'] }}"`. Plus de `data-cat`.

### 10.4 — Lien externe hardcodé
✅ **RÉSOLU** — Le lien utilise `{{ $s['websiteUrl'] ?? '#' }}` (dynamique depuis le modèle). Fallback `#` si pas d'URL.

### 10.5 — Pagination : flash initial de tous les partenaires
✅ **RÉSOLU** — `apply2()` est appelé à l'initialisation (ligne 410 de oaat.js). Les cartes page > 1 sont masquées au chargement.

### 10.6 — `$t` non transmis au partial
✅ **RÉSOLU** — `'t' => $t` est passé dans l'include de `_partenaires_profils` (partenaires.blade.php:72).

### 10.7 — `$maxProj` inutile
**Non résolu** — `$maxProj` n'existe plus (variable supprimée, utilisation directe de `$maxProjectsListed`).

### 10.8 — `PartnerCategory::cases()` appelé dans la vue
✅ **RÉSOLU** — Les catégories sont pré-calculées dans le contrôleur (`$categories = [{value, label, labelEn, count}]`) et la vue itère sur `$categories`.

**Résumé** : 6/7 violations auditées sont résolues.


## 11. Plan de correction

### 11.1 — Contrôleur : enrichir `$statsPart` ✅ FAIT
Le contrôleur `PartenaireController@index` pré-calcule déjà toutes les clés nécessaires (slug, catLabel, catValue, desc, searchableText, projetsTake, projetsRestants, initials, websiteUrl). Voir section 7.2 pour le schéma complet.

### 11.2 — Vue : remplacer `@php` par données pré-calculées ✅ FAIT
1. ✅ Bloc `@php` supprimé (plus qu'un lookup `$s = $statsPart[...] ?? []`)
2. ✅ `data-cat` → `data-c`
3. ✅ 6 `data-en` → `$t('fr', 'en')`
4. ✅ Lien externe : `{{ $s['websiteUrl'] ?? '#' }}`
5. ✅ `data-q` → `$s['searchableText']`
6. ✅ `data-ps="{{ $perPage }}"` sur `#gr`

### 11.3 — `pages/partenaires.blade.php` ✅ FAIT
`'t' => $t` passé dans l'include de `_partenaires_profils`.

### 11.4 — Rendre `_partenaires_stats` dynamique (P2)
**À faire** : remplacer les 3 valeurs en dur par `$stats['valeur']` + `$t(stats.fr, stats.en)`.

### 11.5 — Rendre `_partenaires_hero` dynamique (P3)
**À faire** : badge compteur → `{{ $compteurs['total'] }}`, période → `{{ $periode }}`.

### 11.6 — Seeder : assigner les catégories (P4)
**À faire** : Mettre à jour `PartnerSeeder` pour assigner `category` aux partenaires selon le tableau §9.

### 11.7 — PS=4 → lire `data-ps` (P8)
✅ **FAIT** (`oaat.js §27`) : `const PS=Math.max(1,+((gr&&gr.dataset.ps)||4));`
Le nombre de pages côté client coïncide désormais avec les boutons `.pn` rendus par
le serveur depuis `config('oaat.partenaires.per_page')` (PATTERNS §19.3).


## 12. Checklist correction

- [x] §2 : 8 calculs supprimés de la vue, déplacés dans le contrôleur
- [x] §19.4 : 0 nouveaux `data-en` — tous remplacés par `$t('fr', 'en')`
- [x] §19.1 : `data-cat` → `data-c` (filtres réparés)
- [x] Lien externe : dynamique ou conditionnel (plus de `undp.org` en dur)
- [x] `data-ps="{{ $perPage }}"` sur `#gr` (JS lit la config)
- [x] `$t` passé au partial
- [x] Pagination initiale : `apply2()` doit cacher cartes page > 1 au load
- [x] `sw()` locale dans §27 (ReferenceError fixée)
- [x] `apply2()` appelé à l'initialisation
- [x] Style actif `border-ochre text-lake` (cohérent domaines)
- [x] `ok2` utilise `e.dataset.c` (data-c, pas ct==k)
- [x] Aucune classe CSS, id, structure HTML modifiée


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

*Document créé le 2 décembre 2026 — Dernière mise à jour : 4 décembre 2026*
