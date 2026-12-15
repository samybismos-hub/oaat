# Implémentation — Page Galerie / Médiathèque (« Album »)

> Mémoire de travail pour **toute** l'implémentation de la page Album (menu « Galerie »).
> À lire avec `PATTERNS.md` avant toute écriture.

## 0. État d'avancement

| Étape | Contenu | Statut |
|---|---|---|
| **1. Migration JS** | `Galerie.html` → `public/js/oaat.js` §23 | ✅ fait |
| 2. PHP | `GalerieController@index()` via `AlbumMediaPresenter` | ✅ fait (14/12/2026) |
| 3. Vue `pages/galerie-index` | Assemblage des 10 partials `_galerie_*`, DOM conforme au **§3** | ✅ fait (15/12/2026) |
| 4. Contrat de données | `custom_properties` + 4 correctifs presenter/contrôleur + bascule `#vq`/`#treq` vers la page contact (**§6.A**) | ✅ fait (15/12/2026) |
| 4 bis. UI Filament | onglet « Métadonnées des photos » — source d'écriture des `data-*` (**§6.F**, dette D2) | ✅ fait (15/12/2026) |
| 5. `AlbumSeeder` | photos de démo + métadonnées (**§6.C**) | ✅ fait (15/12/2026) |
| 6. Tests | `GalerieIndexTest` (**§6.D**) | ✅ fait (15/12/2026) |

> **Audit du 15/12/2026** : la vue *et* ses 10 partials sont écrits et **rendus
> sans erreur** (vérifié par rendu réel, cf. **§5.4**). Ce qui manque n'est plus
> côté vue : c'est **la donnée** (0 photo en base → JS §23 inerte) et **4 défauts
> de contrat** (§5.4). Le programme §6 en découle.
>
> **Lot A exécuté le 15/12/2026** : D6, D7, D8 et D10 sont corrigés. Aucun
> envoi d'e-mail dans la galerie : `#vq` (visionneuse) et `#treq` (panier)
> pointent vers la page contact, et `MAILTO`/`reqLink`/`mailtoSel` ont été
> supprimés de `oaat.js` §23. Restent **B** (partials), **C** (seeder) et
> **D** (tests).
>
> **Lot B exécuté le 15/12/2026** : D9 (`data-tg` = **FR exact** de `data-tags`,
> libellé `.vtg` traduit par `$t()`) et D11 (filmstrip `#vfl` en
> `loading="lazy"` + `alt` traduit) corrigés dans `_galerie_visionneuse`.
> B3 vérifié : `_galerie_media` sert déjà les 21 attributs et `data-dl` est
> alimenté par A1 → **aucune modification** de ce partial.
>
> **Lot C exécuté le 15/12/2026** : `AlbumSeeder` sème **3 albums et 12 photos**
> décrites (dont un album rattaché à un projet, et une photo volontairement
> sans métadonnées pour éprouver les replis). Les images sont générées par GD
> (hors-ligne). `tests/Feature/AlbumSeederTest.php` (7 tests, 37 assertions)
> verrouille le volume, les clés du §3.3 et l'idempotence.
>
> **Lot D exécuté le 15/12/2026** : `tests/Feature/GalerieIndexTest.php`
> (**10 tests, 216 assertions**) verrouille le §6.D de bout en bout. Trois
> défauts réels ont été révélés et corrigés : les **collections ne
> s'affichaient pas** pour les photos téléversées (**D13**), `id="fn"` et
> `id="so"` étaient rendus **deux fois** (HTML invalide), et cinq classes
> `group-data-[view/list]` empêchaient le bon style de la vue liste. Le
> programme §6 est **intégralement réalisé** (A → F).

## 1. Stratégie globale

1. **Le JS ne crée aucun HTML** : il filtre/trie/positionne les `<figure class="ph">` servies par PHP.
2. **Tout calculable est rendu en PHP** : `data-*`, facettes, onglets, chips, `$t()`.
3. **Langue NON gérée en JS** : routes `/fr` ↔ `/en` + `$t()`. Ne pas migrer `tr()`, `setL()`, `TT`.
4. Tout hook DOM ajouté côté PHP doit être documenté au **§3**.

## 2. Inventaire JS maquette (l.36-245)
:
### 2.1 Déjà dans `oaat.js`

| Fonction | Maquette | oaat.js |
|---|---|---|
| `$` / `$$` | 36 | en-tête |
| `toast` | 40 | §2 |
| Menu mobile | 42-43 | §3 |
| Méga menu | 44-46 | §16 |
| Compteurs/révélations | 48-53 | §5 |
| Défilement + scrollspy | 54-55 | §6 |

### 2.2 Migrées dans §23 de `oaat.js`

| Fonction | Maquette | §23 |
|---|---|---|
| Normalisation `nz` | 61 | 23.1 |
| Référence `OAAT-xxxx` | 62 | 23.1 |
| Catalogue `IT` depuis data-* | 72 | 23.1 |
| État `S`, facettes `SETS` | 75-77 | 23.1 |
| Matcher `m(it,skip)` | 78-83 | 23.1 |
| Tris + `setSort` | 86-87 | 23.2 |
| Layout + ResizeObserver | 89-104 | 23.3 |
| `updFacets` | 106-119 | 23.4 |
| Sélection + `#tray` | 122-125 | 23.5 |
| `syncUrl` URL partageable | 127, 234-238 | 23.6 |
| `refresh` / `clearAll` | 128-137 | 23.6 |
| Commandes facettes | 139-153 | 23.7 |
| Tiroir mobile | 154-155 | 23.7 |
| **Visionneuse** `#vw` | 166-213 | 23.9 |
| Clavier global | 215-232 | 23.10 |
| Lien direct `#gN` | 240, 245 | 23.11 |

## 3. Contrat DOM

### 3.1 Figure du catalogue (`_galerie_media.blade.php`)

```html
<figure id="g1" class="ph" data-id="1" data-y="2024" data-w="900" data-h="600"
        data-cat="projets" data-th="educ" data-lieu="sk" data-ori="landscape"
        data-par="beting|aap" data-col="phares" data-use="projets accueil"
        data-tf="Titre FR" data-te="Title EN"
        data-pfr="Lieu FR" data-pen="Place EN"
        data-src="https://…/source" data-sfr="Source FR" data-sen="Source EN"
        data-tags="ecole~school" data-dl="OAAT-0001.jpg"
        data-q="mots normalises sans accents oaat-0001">
```

Séparateurs lus par §23.1 : `data-par` = `|`, `data-col` et `data-use` =
espace, `data-tags` = `fr~en|fr2~en2`.

| Attribut | Lu par | Rôle |
|---|---|---|
| `data-id` | 23.1 / 23.9 | clé du lien direct `#gN`, du panier `oaat-sel`, des `.fs` |
| `data-y` | 23.1 / 23.2 | tri + filtre années |
| `data-w` / `data-h` | 23.1 **et §5** | ratio mosaïque **et** révélation `[data-w]` de §5 (double usage assumé) |
| `data-cat` `data-th` `data-lieu` `data-ori` `data-par` `data-col` `data-use` | 23.1 / 23.4 | onglets + facettes |
| `data-tf` `data-te` `data-pfr` `data-pen` | 23.2 / 23.9 | tri A–Z + fiche technique (`L()`) |
| `data-src` `data-sfr` `data-sen` | 23.9 | lien « voir la source » (`#vsrc` / `#vsrt`) |
| `data-tags` | 23.9 | puces `.vtg` — la comparaison porte sur le **FR** (`t[0]`) |
| `data-dl` | 23.9 | **nom de fichier** du téléchargement (`#vd.download`) |
| `data-q` | 23.1 / 23.7 | recherche plein texte normalisée (`nz`) : titres, réf., lieu, projet, partenaires, collections, usages, mots-clés |

Enfants obligatoires de la figure (23.5 / 23.9) : `button.open` (ouvre la
visionneuse), `button.sel` (sélection, `aria-pressed`), `.meta` (vue liste).

### 3.2 IDs requis — tous présents et vérifiés au rendu

| Groupe | Éléments | Partial |
|---|---|---|
| Héro | `#top`, `#sl0`, `#hlp`, `[data-n]` (compteurs §5) | `_galerie_hero` |
| Bandeau collections | `#cs`, `.cc[data-col]` | `_galerie_collections` |
| Barre d'outils | `#tabs` + `.tb[data-c]`, `#fbtn` (+ `#fn`), `#q`, `#rc`, `#dens`, `#so`, `.vb[data-v]` | `_galerie_barre` |
| Facettes + années | `#fb`, `#fclose`, `#fbk`, `input[data-f]`, `#y0`, `#y1`, `#y0t`, `#y1t`, `#yr`, `.yb`, `.dec`, `#fclr` | `_galerie_facettes` |
| Chips | `#chips`, `.chip[data-f][data-v]`, `#chy`, `#chq`, `#cclr` | `_galerie_chips` |
| Grille | `#gr` + `figure.ph`, `#em` (+ `.emc`), `#pg2`, `#more`, `#snt` | `_galerie_grille` |
| Sélection | `#tray`, `#tn`, `#tl`, `#tall`, `#tinv`, `#tcp`, `#tclr`, `#treq` | `_galerie_tray` |
| Aide clavier | `#help`, `#hx` | `_galerie_aide` |
| Visionneuse | `#vw`, `#vbar`, `#vcn`, `#vzi`/`#vzo`/`#vz0`/`#vsl`/`#vfs`/`#vii`/`#vx`, `#vst`, `#vi`, `#vp`/`#vn`, `#vpr`, `#vfl` + `.fs[data-id]`, `#vin`, `#vcat`, `#vt`, `#vm1`…`#vm10`, `.vtg[data-tg]`, `#vs` (+ `.v-off`/`.v-on`), `#vd`, `#vc`, `#vsh`, `#vq`, `#vsim`, `#vsrc`, `#vsrt` | `_galerie_visionneuse` |
| Divers | `#cpi` (presse-papiers — page), `#pg`/`#up`/`#ts` (layout) | page + `layouts.app` |

**Branches JS volontairement inertes** (à ne pas confondre avec des oublis) :
`[data-qs]` (recherches fréquentes retirées du héro) et `#lng` (§28 jamais
activé : le sélecteur de langue du topbar est fait de deux liens `/fr` ↔ `/en`,
conformément à la stratégie « langue non gérée en JS »).

`#vq` (visionneuse) et `#treq` (panier) sont des **liens statiques** vers
`route('contact', objet=i)` : aucune adresse en dur, aucun envoi d'e-mail (D10).

### 3.3 Source des `data-*` : `media.custom_properties` (dette D1)

`AlbumMediaPresenter::toHash()` lit la colonne JSON `media.custom_properties`
et retombe sur le projet / l'album quand la clé manque :

| Clé JSON | Type | Repli presenter | Sortie vue |
|---|---|---|---|
| `w`, `h` | int | `800`, `600` | `data-w`, `data-h` |
| `ori` | `landscape` \| `portrait` | déduit du ratio | `data-ori` |
| `title_fr`, `title_en` | string | titre de l'album | `data-tf`, `data-te` |
| `cat` | slug | slug du domaine du projet | `data-cat` + `catLabel` |
| `th` | slug | slug du domaine du projet | `data-th` |
| `lieu` | slug | `''` | `data-lieu` + `lieuLabel` |
| `cat_label_fr`, `cat_label_en` | string | titre du domaine (FR/EN) | onglets `.tb` |
| `project_fr`, `project_en` | string | titre du projet | `data-pfr`, `data-pen` |
| `year` | `YYYY` | `project.start_date` | `data-y` |
| `src` | url | `''` | `data-src` |
| `source_fr`, `source_en` | string | `''` | `data-sfr`, `data-sen` |
| `par` | string[] | `[]` | `data-par` |
| `col` | string[] | `[]` | `data-col` |
| `use` | string[] | `[]` | `data-use` |
| `tags` | `[{fr,en}]` | `[]` | `data-tags` |

`ref`, `q`, `card`, `thumb`, `dl` sont **calculés** (jamais stockés).


## 4. Notes de migration

- **Langue** : pas de bascule client (routes + `$t()`).
- **`data-id` stable** : clé du lien direct `#gN` et du panier `oaat-sel`.
- **localStorage** : clés `oaat-sel`, `oaat-view`, `oaat-dens`.
- **Isolation** : §23 s'active si `#gr` + `figure.ph` existent.

---

## 5. Étape 3 — Logique métier

### 5.1 État des lieux fonctionnel (vérifié le 15/12/2026)

| Pièce | Statut |
|---|---|
| `Album` (modèle) | ✅ titre traduisible, collection `photos` (disk public) + conversions `thumb`/`card` `nonQueued()` |
| `Media` (vendor) | ✅ colonne `custom_properties` (table `media`), conversions **GD disponible** (`php -m` → gd, exif ; `config/media-library.php` non publié → défauts v11) |
| `GalerieController@index()` | ✅ Refactorisé (14/12/2026) + correctif **D6** (filtre des `cat` vides) — 15/12/2026 |
| `pages/galerie-index.blade.php` | ✅ Assemblée (10 partials), rendue sans erreur (0 média → 51 849 o ; 3 médias simulés → 63 870 o) |
| `_galerie_*` (10 partials) | ✅ Écrits, conformes au §3.2 — correctifs **D9/D11** dans `_galerie_visionneuse` (15/12/2026) |
| `AlbumMediaPresenter` | ✅ `toHash()` — correctifs **D6/D7/D8** + repli `col` = collection de l'album (**D13**, 15/12/2026) ; reste la doc `ori` (§5.4) |
| `config('oaat.galerie.collection_palette')` | ✅ 10 teintes |
| `Route GET /galerie` (`galerie.index`) | ✅ Pointe sur `GalerieController@index` |
| `Route GET /galerie/{slug}` (`galerie.show`) | ❌ **`GalerieController@show()` n'existe pas** (aucune méthode, aucune vue `galerie-show`) → 500 si visitée |
| `oaat.js` §23 | ✅ Filtre, trie, visionneuse — **ne s'active que si `#gr` + `figure.ph`** existent |
| `layouts.app` | ✅ `@stack('scripts')`, `main`, `#pg`/`#up`/`#ts` — **pas** de `data-mailto` (décision : aucun envoi d'e-mail, cf. §6.A5) |
| `AlbumSeeder` | ✅ 3 albums, **12 photos décrites** (15/12/2026 — lot C) |
| `AlbumForm` / `AlbumResource` | ✅ Upload + `w`/`h`/`ori` figés au téléversement ; métadonnées par photo dans l'onglet dédié (lot F) |
| `GalerieIndexTest` | ✅ 10 tests, 216 assertions (15/12/2026 — lot D) : 200 FR/EN, 71 hooks + anti-doublon d'`id`, 21 attributs, replis, collections, filmstrip, liens contact |
| `AlbumSeederTest` | ✅ 7 tests, 37 assertions (15/12/2026 — lot C) : volume, images/conversions, clés §3.3, replis, idempotence, rendu des 12 figures |

### 5.2 Dettes

- **D1** ✅ **Corrigée (15/12/2026)** : `custom_properties` a désormais **deux sources d'écriture** — l'onglet « Métadonnées des photos » (lot F, cf. D2) et le jeu de démonstration `AlbumSeeder` (lot C, §6.C). Emplacement retenu : colonne JSON `media.custom_properties` (schéma **documenté au §3.3**).
- **D2** ✅ **Corrigée (15/12/2026)** : l'onglet « Métadonnées des photos » de la fiche album (`PhotosRelationManager` + `MediaMetadataForm`, cf. §6.F) donne une source d'écriture aux 18 clés du §3.3. Les replis projet/album restent utiles pour les photos non décrites.
- **D3** : Refactorisé : `AlbumMediaPresenter::toHash()` extrait du contrôleur. ✅
- **D4** : `Setting::current()` transmis comme les autres contrôleurs publics — or la vue ne consomme `$settings` nulle part (la piste `data-mailto` est **abandonnée**, cf. D10).
- **D5** ✅ **Corrigée (15/12/2026)** : `AlbumSeeder` sème 3 albums / 12 photos décrites (lot C, §6.C) → la page a de la matière, `oaat.js` §23 s'active et facettes/visionneuse sont démontrables. La photo volontairement **sans** métadonnées de l'album « chantier » sert de témoin des replis projet/album.
- **D6** ✅ **Corrigé (15/12/2026)** : repli `cat = 'general'` (« Général »/« General ») dans `AlbumMediaPresenter` + `->filter()` sur `$categories` dans le contrôleur. L'onglet fantôme `data-c=""` (2 occurrences au rendu) ne peut plus apparaître.
- **D7** ✅ **Corrigé (15/12/2026)** : `dl` = `OAAT-0001.<ext>` (`pathinfo($media->file_name)` — la table `media` n'a **pas** de colonne `extension`) → `#vd.download` reçoit bien un nom de fichier.
- **D8** ✅ **Corrigé (15/12/2026)** : `q` couvre désormais `tf te ref lieu pfr pen par col use tags`, normalisé par `Str::ascii()` → `lower()` → ponctuation remplacée par un espace → `squish()`. Corrige au passage la **perte des accents** (l'ancien `replaceMatches` transformait « école » en « cole », que `nz()` ne pouvait plus retrouver).
- **D9** ✅ **Corrigé (15/12/2026)** : `data-tg` porte le **FR exact** de `data-tags` (`$tag['fr'] ?? clé`, **jamais** `slug`) et le libellé visible est traduit (`$t($tagFr, $tagEn)`).
- **D10** ✅ **Arbitré + corrigé (15/12/2026)** : **aucun envoi d'e-mail** dans le projet — tous les contacts passent par la page contact. `MAILTO`, `reqLink` et `mailtoSel` supprimés de `oaat.js` §23 ; `#vq` (visionneuse) et `#treq` (panier) = liens statiques vers `route('contact', ['locale' => $locale, 'objet' => 'i'])`. Aucun `data-mailto` ajouté au `<body>`.
- **D11** : libellés de facettes = **slugs bruts** (décision assumée) — ✅ **filmstrip corrigé (15/12/2026)** : vignettes `#vfl` en `loading="lazy"` + `alt` traduit (la visionneuse est masquée au chargement, le JS ne lit que `.fs[data-id]`).
- **D12** : §30 (`dmApply`) réécrit les liens `.sh` sans `href` en `mailto:?subject=…` (partage par e-mail, pages documents/domaines) — **hors galerie**, non touché par le lot A : à trancher si la règle « aucun envoi d'e-mail » s'y applique aussi.
- **D13** ✅ **Corrigée (15/12/2026)** : **les collections ne s'affichaient pas** pour les photos téléversées depuis l'administration. Cause : `AlbumForm` ne pose que `w`/`h`/`ori`, or `buildCollections()` ne lisait que la clé `col` → `$collections` vide → le partial `_galerie_collections` ne rendait **ni `#cs` ni `.cc[data-col]`**. Correctifs : (1) `AlbumMediaPresenter` ajoute **toujours** le slug de l'album à `col` (les collections saisies à la main restent prioritaires et précèdent) ; (2) `buildCollections()` reçoit `$albums` et prend le **titre de l'album** (FR/EN) comme libellé du code correspondant, le code brut restant le libellé des collections manuelles ; (3) `_galerie_collections` expose `data-lfr`/`data-len` et `oaat.js` §23.1 alimente `LB.col` → la visionneuse (`#vm6`) affiche le titre et non le slug. Couvert par `test_les_collections_derivent_de_l_album_et_portent_son_titre`.
  - Reste ouvert (non bloquant) : la barre latérale ne propose **pas** de facette « Collections » (le contrôleur ne construit que `th`, `lieu`, `ori`) — le bandeau `#cs` est aujourd'hui le seul point d'entrée. À arbitrer si les collections se multiplient.

### 5.3 Architecture (après refactoring 14/12/2026)

```
GalerieController@index
  → Setting::current()
  → Album::with(['media', 'project.domain'])->get()
  → flatMap AlbumMediaPresenter::toHash($media, $album, $locale)
  → groupBy('cat')          → $categories
  → buildFacetteGroup(x3)   → $facettes
  → buildCollections()      → $collections (palette config)
  → buildAnnees()           → $annees (histogramme)
  → compteurs bruts         → $stats
  → unique(tags)            → $tags
  → view('pages.galerie-index', compact(...))
```

**Nouveaux fichiers :**
- `app/Models/AlbumMediaPresenter.php` — hash média (24 clés)
- `config/oaat.php` section `galerie.collection_palette`

**Décisions d'architecture :**

| Question | Décision |
|---|---|
| Transformation hash média | `AlbumMediaPresenter::toHash()` |
| Palette collections | `config('oaat.galerie.collection_palette')` |
| Bilinguisme | Uniquement dans les vues via `$t()` |
| Labels facettes | Slugs bruts (`fr`/`en` = code) |
| Recherches fréquentes | **Supprimées** |
| Cache | Pas pour le moment |
| Métadonnées photo | `custom_properties` (JSON) |
| Admin métadonnées | Hors périmètre |
| `$settings` | Transmis |
| URL images | `getUrl('thumb')`, `getUrl('card')`, `getUrl()` |
| Référence | `OAAT-` + `media.id` sur 4 chiffres |

### 5.4 Constats de l'audit du 15/12/2026 (preuves)

| Constat | Preuve |
|---|---|
| La vue et ses 10 partials **rendent sans erreur** | Rendu réel via `view('pages.galerie-index')->render()` : 51 849 o (0 média) et 63 870 o (3 médias simulés) ; **tous** les IDs du §3.2 présents une fois |
| 3 `figure.ph` + `.fs[data-id]` + `data-tg` corrects | Sonde avec hashes simulés : `3 <figure>`, `data-tg="ecole"` (= FR), `data-dl="OAAT-0001.jpg"` |
| **§23 inerte en production** | ✅ **Résolu (lot C, 15/12/2026)** : `AlbumSeeder` sème 12 photos → `#gr` contient 12 `figure.ph`, la garde `if(GR&&PHs.length)` est franchie (vérifié par `test_la_page_galerie_rend_les_douze_vignettes`). *État d'origine : `Album::count()=1`, `Media::count()=0`.* |
| Onglet fantôme | `grep -o 'data-c="[^"]*"' | sort | uniq -c` → `2 data-c=""`, `1 data-c="sante"` |
| Aucun envoi d'e-mail dans §23 | `grep -n 'MAILTO\|mailtoSel\|reqLink' public/js/oaat.js` → vide ; `#vq`/`#treq` = page contact (15/12/2026) |
| `.vtg` conformes (D9) | `data-tg` = `$tagFr` (le FR de `data-tags`) et libellé `$t()` ; plus aucune trace de `slug` dans `data-tg` (15/12/2026) |
| Filmstrip différé (D11) | `#vfl img` → `loading="lazy"` + `alt` traduit ; JS §23.9 ne lit que `.fs[data-id]` |
| §23 n'affecte aucune autre page | `grep -rn 'class="ph' resources/views/` hors `_galerie_*` → vide |
| `galerie.show` orpheline | `php artisan route:list --path=galerie` → 2 routes ; contrôleur = `index()` seulement |
| Conversions d'image possibles | `php -m` → `gd`, `exif` → intervention/image v3 (embarqué dans medialibrary 11) générera `thumb`/`card` |

### 5.5 Critères de recette (état au 15/12/2026)

| # | Critère | État |
|---|---|---|
| 1 | `/fr/galerie` et `/en/galerie` → 200, titres/meta corrects, aucune donnée en dur non traduite | ✅ `/fr` **et** `/en` → 200, libellés traduits et non fuités (`GalerieIndexTest`) |
| 2 | `≥ 1` `figure.ph`, chaque figure portant **les 21 attributs** du §3.1 | ✅ les 21 attributs vérifiés à la valeur près sur une figure complète, plus les replis (photo nue / photo peu décrite) |
| 3 | Filtres : recherche, onglets, cases, double curseur années, chips, collections, tri, densité, vues | ⏳ manuel (JS `oaat.js` §23 — non testable en HTTP) ; les **hooks** et les données qui l'alimentent sont, eux, testés |
| 4 | Visionneuse : ouverture, clavier, filmstrip, sélection, téléchargement `OAAT-0001.jpg` | ⏳ manuel ; le filmstrip (`.fs[data-id]`, `alt`, `data-tg` FR) et `data-dl` = `OAAT-xxxx.jpg` sont testés |
| 5 | Aucun onglet/chip à libellé vide (D6), aucun `data-en` dans le HTML | ✅ `data-c=""` une seule fois, tout onglet a un libellé, aucune case/chip sans valeur, aucun `data-en` (`GalerieIndexTest`) |

---

## 6. Programme d'implémentation (reste à faire)

### A. Contrat de données — 4 correctifs + bascule des demandes vers la page contact — ✅ **FAIT (15/12/2026)**

| # | Fichier | Action | État |
|---|---|---|---|
| A1 | `app/Models/AlbumMediaPresenter.php` | `dl` = `OAAT-0001.<ext>` (`pathinfo($media->file_name)`, repli `jpg`) — **jamais** `getUrl()` | ✅ |
| A2 | idem | `q` = `tf te ref lieu pfr pen par col use tags`, via `Str::ascii()` → `lower()` → ponctuation→espace → `squish()` (même normalisation que `nz()`) | ✅ |
| A3 | idem | `cat` → `general` si vide, avec libellés « Général »/« General » (et repli slug sinon) | ✅ |
| A4 | `app/Http/Controllers/Public/GalerieController.php` | `$categories` : `->filter(fn (Collection $items, $cat) => (string) $cat !== '')` | ✅ |
| A5 | **révisé** : aucun envoi d'e-mail | `MAILTO`, `reqLink`, `mailtoSel` **supprimés** de `oaat.js` §23 ; `#vq` (`_galerie_visionneuse`) et `#treq` (`_galerie_tray`) → `route('contact', ['locale' => $locale, 'objet' => 'i'])`. **Aucun `data-mailto` ajouté au `<body>`** | ✅ |

**Preuves d'exécution** : `php -l` OK (presenter + contrôleur) ; `node --check public/js/oaat.js` OK ;
`php artisan view:cache` → *Blade templates cached successfully* ;
`Str::of('École & Théâtre — 2024')->ascii()->lower()->replaceMatches(...)->squish()` → `ecole theatre - 2024` ;
`grep -n 'MAILTO\|mailtoSel\|reqLink' public/js/oaat.js` → vide.

> **Conséquence assumée** : `#vq`/`#treq` perdent le contexte de l'image (références, titres).
> Le formulaire de contact ne consomme que `?objet=` (`_contact.blade.php` l.25). Évolution
> possible plus tard : `?objet=i&ref=OAAT-0001` **si** `_contact` apprend à le lire.

### B. Correctifs des partials (vue) — ✅ **FAIT (15/12/2026)**

| # | Fichier | Action | État |
|---|---|---|---|
| B1 | `_galerie_visionneuse.blade.php` | `data-tg` = FR exact (`$tag['fr'] ?? clé`, **sans** `slug`) + libellé `$t($tagFr, $tagEn)` (D9) | ✅ |
| B2 | idem | vignettes `#vfl` : `loading="lazy"` + `alt` traduit (D11) | ✅ |
| B3 | `_galerie_media.blade.php` | **vérifié** : 21 attributs servis, `data-dl` = `$m['dl']` (alimenté par A1) → rien à changer | ✅ |

**Preuves d'exécution** : `php artisan view:cache` → *Blade templates cached
successfully* ; `grep 'data-tg'` → `{{ $tagFr }}` (plus aucune trace de `slug`) ;
`grep 'loading="lazy"'` → présent sur `#vfl img`.

### C. `AlbumSeeder` — débloquer la démonstration (D1/D5) — ✅ **FAIT (15/12/2026)**

| # | Exigence | État |
|---|---|---|
| C1 | 3 albums, dont **un rattaché à un projet**, ~12 photos | ✅ `album-de-demonstration` (4 photos, sans projet), `ecoles-et-formations-karhale` (4, sans projet), `chantier-ponts-kasandjala` (4, rattaché à `ponts-kasandjala-i-et-ii`) — **12 photos au total** |
| C2 | Images **générées par GD** dans `storage/app/demo-galerie/` (1600×1200 et 1200×1600) | ✅ 12 fichiers `galerie-demo-NN.jpg` (528 K), aucune requête réseau |
| C3 | `addMedia(…)->usingFileName('OAAT-0001.jpg')->withCustomProperties([…])` | ✅ + **`preservingOriginal()`** : sans lui Spatie **déplace** la source et l'image est régénérée à chaque seed |
| C4 | Clés du **§3.3** renseignées ; jamais `ref`/`q`/`card`/`thumb`/`dl` | ✅ `seedPhotos()` fusionne `w`/`h`/`ori` (dimensions de la définition, celles qui ont servi à générer l'image) dans `custom_properties` ; les clés calculées restent au présentateur |
| C5 | Idempotence sur `Media::count()` | ✅ sortie immédiate si `Media::count() > 0` ; albums posés par `updateOrCreate` (slug) |
| C6 | Renvoi au §3.3 dans `PATTERNS.md` (`Médias galerie`) | ✅ complété : règles GD / `preservingOriginal()` / idempotence `Media::count()` |

**Preuves d'exécution (15/12/2026)** : `tests/Feature/AlbumSeederTest.php` → **7 tests, 37 assertions, toutes vertes** ;
`ls storage/app/demo-galerie/ | wc -l` → `12` ; `getimagesize('…/galerie-demo-02.jpg')` → `1200x1600` (portrait) ;
`php -m | grep -E 'gd|exif'` → présents (intervention/image peut produire `thumb`/`card`).

> **Témoin de repli** : la **dernière** photo de l'album « chantier » est volontairement
> dépourvue de métadonnées → elle doit afficher le titre du projet, `logistique`/`Logistique`
> et l'année `2007` (dérivés), et un `lieu` vide. C'est le cas que vérifie
> `test_une_photo_sans_metadonnees_retombe_sur_le_projet`.

### D. Tests — `tests/Feature/GalerieIndexTest.php` — ✅ **FAIT (15/12/2026)**

**10 tests, 216 assertions, toutes vertes** (`php artisan test --filter=GalerieIndexTest`).

| # | Test | Ce qui est verrouillé |
|---|---|---|
| D1 | `test_la_galerie_repond_en_francais_et_en_anglais` | `/fr/galerie` et `/en/galerie` → 200 ; `lang="fr"`/`lang="en"` ; libellés traduits présents **et** non fuités (aucun « Start slideshow » en FR) |
| D2 | `test_tous_les_hooks_dom_du_contrat_sont_presents` | les **71** identifiants du §3.2 + `#vm1…#vm10`, chacun **exactement une fois** ; classes `.ph/.open/.sel/.meta/.tb/.vb/.cc/.chip/.fs/.vtg/.dec/.yb/.emc` ; `#em` masqué dès qu'il y a des médias |
| D2b | idem | **scan générique de doublons d'`id`** dans la galerie (héro → footer) — garde-fou ajouté après deux collisions réelles (voir D13) |
| D3 | `test_une_figure_complete_sert_les_vingt_et_un_attributs_du_contrat` | les **21 attributs** du §3.1 avec leurs valeurs exactes (dont `data-par` en `\|`, `data-col`/`data-use` en espace, `data-tags` en `fr~en\|…`), `data-dl` = `OAAT-xxxx.jpg`, `data-q` translittéré/minuscule et cherchable par référence |
| D4 | `test_la_figure_expose_ouverture_selection_et_metadonnees` | enfants obligatoires `button.open` / `button.sel` (`aria-pressed="false"`) / `.meta` ; `width`/`height`/`alt`/`loading="lazy"` sur l'image |
| D5 | `test_aucun_onglet_ni_facette_sans_libelle_et_aucun_data_en` | D6 : `data-c=""` **une seule fois** (« Tout »), tout onglet a un libellé, aucune case `value=""`, aucun `data-v=""`, **aucun `data-en=`** |
| D6 | `test_les_collections_derivent_de_l_album_et_portent_son_titre` | D13 : `.cc[data-col]` pour chaque album + collections saisies ; libellé = titre d'album localisé ; compteur de photos |
| D7 | `test_une_photo_sans_metadonnees_utilise_les_replis_du_contrat` | titre/catégorie (`general`)/collection hérités de l'album ; `w/h/ori` du téléversement ; `data-lieu=""` ; `data-y` **omis** quand vide |
| D8 | `test_une_photo_peu_decrite_herite_du_projet_et_de_son_domaine` | `cat`/`th`/`y`/`pfr`/`pen` dérivés du projet, `data-par=""`, libellé d'onglet = nom du domaine |
| D9 | `test_la_visionneuse_recoit_une_vignette_par_photo_et_les_mots_cles_francais` | un `.fs[data-id]` par photo ; `loading="lazy"` + `alt` non vide ; D9 : `data-tg` = **FR exact** (aucun `pipe`/`water`) |
| D10 | `test_les_demandes_pointent_vers_la_page_contact_sans_mailto` | `#vq` et `#treq` = `route('contact', objet=i)` ; **aucun `mailto:` dans la galerie** (périmètre héro → footer, le bloc « Coordonnées » du footer restant légitime) ; aucun `data-mailto` |

**Hors-ligne** : les images des tests sont générées par GD dans
`storage/framework/testing/galerie/` (réutilisées d'un test à l'autre),
`Storage::fake('public')` simule le disque — **aucun `addMediaFromUrl`**, aucune
requête réseau. Les fixtures sont créées à la main (domaine, projet, albums),
sans semer `DatabaseSeeder` : la suite reste rapide.

**Défauts réels révélés par ces tests (corrigés le 15/12/2026)** :

| Défaut | Preuve | Correctif |
|---|---|---|
| `id="fn"` rendu **deux fois** (badge de filtres + « Liens rapides » du footer) → HTML invalide, `$('#fn')` ambigu | test D2 : « Le hook #fn doit être présent exactement une fois » | `_footer.blade.php` : `<ul id="fn">` → `id="fnav"` (aucune référence JS/CSS) |
| `id="so"` rendu **deux fois** (tri de la galerie + bloc « Réseaux sociaux » du footer) | test D2 : « Le hook #so … » | `_footer.blade.php` : `id="so"` **supprimé** (attribut inutilisé ; la classe `.sc` porte le style). Corrige aussi la page Documents, où `_documents_feed` réutilise `#so` |
| `group-data-[view/list]/g:` (5 occurrences) au lieu de `view=list` → bouton de sélection mal stylé en vue liste | revue du partial | `_galerie_media.blade.php` corrigé |


### E. Décisions à trancher (à consigner ici une fois arbitré)

**Tranché le 15/12/2026 (lot A)** : *aucun envoi d'e-mail* — toutes les demandes
d'images passent par la **page contact** (`route('contact', objet=i)`), y compris
`#vq` et `#treq`. `data-mailto` est définitivement écarté (D10).

| Question | Options |
|---|---|
| Métadonnées photo | (a) seeder seul — prod = replis vides ; (b) UI Filament dans `AlbumForm` (hors périmètre actuel) ; (c) dérivation automatique depuis le projet |
| `Route galerie.show` | (a) implémenter `show()` + vue `galerie-show` ; (b) retirer la route |
| Libellés de facettes | slugs bruts (statu quo) **ou** table de libellés `config('oaat.galerie.labels')` |
| D12 (`mailto` de §30 sur les liens `.sh`) | (a) laisser tel quel (hors galerie) ; (b) supprimer le repli e-mail de §30 aussi |
| **UI Filament des métadonnées (D2)** | ✅ **Tranché (15/12/2026)** : (a) RelationManager « Photos » sur la fiche album — **réalisé** (§6.F). Pas de ressource globale `MediaResource` (l'onglet album suffit et évite de dupliquer l'autorisation d'un modèle non applicatif). |
| `w`/`h`/`ori` | ✅ **Tranché (15/12/2026)** : (a) **auto** au téléversement (`TemporaryUploadedFile::dimensions()` + `customProperties()`), affichés en lecture seule dans l'onglet. |
| `cat` / `th` | ✅ **Tranché (15/12/2026)** : (b) `Select` de **tous** les domaines + repli « general », avec `cat_label_fr`/`cat_label_en` renseignés automatiquement (champs `Hidden`). |
| `title_fr` obligatoire ? | ✅ **Tranché (15/12/2026)** : (b) facultatif + badge « Complètes / À compléter » dans la liste (le repli « titre de l'album » évite tout trou côté public). |
| `lieu` | ✅ **Tranché (15/12/2026)** : (a) `TextInput` libre (code court) — aucun référentiel de lieux n'existe aujourd'hui. |

### F. UI Filament des métadonnées photo (D2) — ✅ **FAIT (15/12/2026)**

Objectif atteint : les clés du §3.3 ont désormais une **source d'écriture**.

**Livré** (aucune migration : la colonne JSON `media.custom_properties` existait) :

| # | Fichier | Rôle |
|---|---|---|
| 1 | `app/Filament/Resources/Albums/RelationManagers/PhotosRelationManager.php` | Onglet « Métadonnées des photos » : table des photos (réf., aperçu, titre, catégorie, année, état, fichier), filtres (catégorie, année, complètes/à compléter), actions Modifier / Supprimer |
| 2 | `app/Filament/Resources/Albums/Schemas/MediaMetadataForm.php` | Formulaire réutilisable des 18 clés (6 sections), convention `components()` + `configure()` |
| 3 | `app/Filament/Resources/Albums/AlbumResource.php` | `getRelations()` → l'onglet apparaît sur « Modifier un album » |
| 4 | `app/Filament/Resources/Albums/Schemas/AlbumForm.php` | `->customProperties(...)` : `w`/`h`/`ori` figés au téléversement (`TemporaryUploadedFile::dimensions()`) |
| 5 | `tests/Feature/AlbumMetadataTest.php` | 5 tests (94 assertions avec `AlbumResourceTest`) |

**Couverture des clés** : `w, h, ori, title_fr, title_en, year, lieu, cat,
cat_label_fr, cat_label_en, th, src, source_fr, source_en, par, col, use, tags`
(18 clés). Seules `project_fr`/`project_en` ne sont pas saisies : elles sont
dérivées du projet par le présentateur.

**Point technique validé (spike du 15/12/2026)** : l'édition par **notation
pointée** (`custom_properties.title_fr`) fonctionne sur le modèle `Media` —
Filament reconstruit un tableau imbriqué que la colonne JSON absorbe. Comme
Filament **remplace la colonne entière**, l'action « Modifier » **fusionne** les
clés existantes (`array_merge((array) $record->custom_properties, $data[...])`)
pour ne jamais perdre `w`/`h`/`ori`. Preuve :
`test_l_onglet_ecrit_les_metadonnees_sans_effacer_les_cles_techniques`.

**Deux comportements constatés (à connaître)** :

- `TextInput::numeric()` applique un `NumberStateCast` → `year` est stocké en
  **entier** (`2024`) ; le présentateur le relit via `(string)`.
- MySQL **réordonne les clés des objets JSON** (`en` avant `fr`) : ne jamais
  comparer un tableau de `tags` par ordre, toujours par clé.

**Décisions arbitrées** : D-cat = (b), D-req = (b), D-tech = (a), D-lieu = (a),
pas de ressource globale `MediaResource` (détail au §6.E).






J'ai terminé toutes les vérifications factuelles. Voici le plan complet, avec pour chaque point la preuve tirée du code.

---

# Plan — UI Filament des métadonnées par photo

## 0. Ce que j'ai vérifié avant de proposer (faits, pas suppositions)

| Point | Constat | Preuve |
|---|---|---|
| Versions | `filament/filament` **^5.8**, `filament/spatie-laravel-media-library-plugin` **5.8.4**, `spatie/laravel-medialibrary` **^11.23** | `composer.json` |
| Modèle des médias | `config/media-library.php` **n'est pas publié** → le modèle reste `Spatie\MediaLibrary\MediaCollections\Models\Media`, exactement celui importé par `Album.php` | `ls config/` + `Album.php:11` |
| Collection à filtrer | La galerie publique lit `$album->getMedia('photos')` → l'UI doit filtrer `collection_name = 'photos'` | `GalerieController:27` |
| `custom_properties` | Colonne **JSON**, castée `array`, `$guarded = []` | `create_media_table.php:24`, `Media.php:77-83` |
| Qui écrit `custom_properties` aujourd'hui | **Personne** (seul `AlbumMediaPresenter` la lit) → aucun conflit d'écriture | `grep` sur `app/` et `database/` |
| Clés réellement lues par la vue | **20 clés** au §3.3 (dont 4 dérivées : `cat_label_fr/en`, `project_fr/en`) | `AlbumMediaPresenter:34-113`, mémoire §3.3 |
| Clé `par`/`col`/`use` | Tableaux de chaînes ; `tags` = liste `[{fr,en}]` | `_galerie_media.blade.php:19-22`, `:34-40` |
| `TagsInput` (v5) | Déshydrate le **tableau brut** (pas de `separator()` posé) → parfait pour `par`/`col`/`use` | `TagsInput.php:50-70` |
| `Repeater` (v5) | Déshydrate en **liste propre** : `array_values($state ?? [])` → `[{fr,en}, …]` conforme §3.3 | `Repeater.php:213` |
| Auto-remplissage à l'envoi | `SpatieMediaLibraryFileUpload::customProperties()` accepte une **Closure** appelée avec le fichier : `evaluate($this->customProperties, ['file' => $file])` | `SpatieMediaLibraryFileUpload.php:150, 340-345` |
| Dimensions du fichier | `TemporaryUploadedFile::dimensions()` existe et renvoie `@getimagesize(...)` (**tableau ou `false`**) | `TemporaryUploadedFile.php:142-147` |
| Autorisations | **Aucun `app/Policies`** → Filament autorise par défaut, comme pour les RelationManagers existants | `ls app/Policies` → absent |
| Suppression d'une photo | Spatie supprime **ligne + fichiers** (original et conversions) via un observer | `MediaLibraryServiceProvider.php:35-37`, `Observers/MediaObserver.php:55` |
| Conventions maison | `Schemas/XxxForm::components()`, `Tables/XxxTable::configure()`, `RelationManagers/`, `Pages/` | arborescence `app/Filament/` |
| Saisie par action | `EditAction` fait `fillForm($record->attributesToArray())` puis, à l'enregistrement, `process(function (array $data, …, Model $record, ?Table $table) { $record->update($data); })` | `EditAction.php:30-37, 66-107` |

---

## 1. Principe retenu : un onglet « Métadonnées des photos » sur la fiche album

Aujourd'hui, les photos se téléversent dans **`AlbumForm`** (champ `SpatieMediaLibraryFileUpload::make('photos')`), qui ne sait gérer que **des fichiers et leur ordre** — pas de métadonnées par photo. Il faut donc un second endroit, dédié à la *donnée* :

```
Albums photo  →  [Modifier un album]  →  Formulaire (téléverser / réordonner)
                                      →  Onglet « Métadonnées des photos » (décrire)
```

Techniquement : un **`RelationManager` sur la relation `media` de l'album**, filtré sur la collection `photos`, avec une action **Modifier** qui ouvre le formulaire de métadonnées en modale.

Pourquoi ce choix :

- **La relation existe déjà** : `Album` utilise `InteractsWithMedia`, donc `Album::media()` est un `MorphMany` exploitable tel quel (aucune migration, aucun nouveau modèle).
- **C'est le patron du projet** : `ProjectResource` monte déjà `PartnersRelationManager` + `AlbumsRelationManager`, testés par `ProjectResourceTest` / `PartnerResourceTest`. On reste dans les conventions.
- **Un onglet apparaît automatiquement sur la page d'édition** : il suffit de déclarer la relation dans `AlbumResource::getRelations()` (absent aujourd'hui) — pas de page à écrire.
- **Alternatives écartées** :
  - *Ajouter les champs dans `AlbumForm`* (à côté du champ Photos) → impossible de faire correspondre proprement un état de formulaire à N lignes `media` (synchronisation fragile, perte de données au réordonnancement).
  - *Une ressource globale `MediaResource`* → utile en transversal, mais moins évidente pour l'admin (« je décris **les photos de cet album** ») ; le modèle `Media` n'est pas un modèle applicatif (`App\Models`), et il faudrait gérer son autorisation. **À garder comme extension ultérieure si tu le souhaites.**

---

## 2. Fichiers créés / modifiés

| # | Fichier | Nature | Rôle |
|---|---|---|---|
| 1 | `app/Filament/Resources/Albums/RelationManagers/PhotosRelationManager.php` | **créé** | L'onglet : table des photos + actions (modifier / supprimer) |
| 2 | `app/Filament/Resources/Albums/Schemas/MediaMetadataForm.php` | **créé** | Le formulaire des métadonnées (statique, réutilisable, convention `AlbumForm`) |
| 3 | `app/Filament/Resources/Albums/AlbumResource.php` | modifié | + `getRelations()` → `[PhotosRelationManager::class]` |
| 4 | `app/Filament/Resources/Albums/Schemas/AlbumForm.php` | modifié | + `->customProperties(closure)` : dimensions figées au téléversement |
| 5 | `Implémentation_Album.md` | modifié | §6.F : plan validé, D2 soldée, décisions consignées |
| 6 | `tests/Feature/AlbumMetadataTest.php` | **créé (lot D/E)** | Preuve de bout en bout (UI → JSON → `data-*`) |

Aucun changement de schéma : `media.custom_properties` existe déjà (JSON).

---

## 3. Le formulaire — `MediaMetadataForm::components()`

Convention identique à `AlbumForm` / `ProjectForm` : `Section` + `->columns(2)`, libellés français, `helperText` explicites. **Tous les chemins d'état sont préfixés `custom_properties.`** (notation pointée Filament sur la colonne JSON castée en tableau).

### Section 1 — « Identité de la photo »

| Champ | Widget | Libellé | Validation | Aide |
|---|---|---|---|---|
| `custom_properties.title_fr` | `TextInput` | Titre de la photo (FR) | `maxLength(180)` | « Laisser vide : la galerie affiche le titre de l'album. » |
| `custom_properties.title_en` | `TextInput` | Photo title (EN) | `maxLength(180)` | « Vide = titre FR. » |
| `custom_properties.year` | `TextInput` | Année | `->numeric()->length(4)` | « AAAA (ex. 2024). Vide = année de début du projet. » |
| `custom_properties.lieu` | `TextInput` | Lieu (code) | `maxLength(60)` | « Code court de la facette « Lieu » (ex. : karhale). » |

### Section 2 — « Classement » (facettes du catalogue public)

| Champ | Widget | Libellé | Aide |
|---|---|---|---|
| `custom_properties.cat` | `Select` (options = domaines + « general ») | Catégorie (onglets du catalogue) | « Alimente les onglets et la facette « Catégorie ». » |
| `custom_properties.cat_label_fr` / `_en` | `Hidden` (auto-remplis) | — | Voir décision **D-cat** ci-dessous |
| `custom_properties.th` | `Select` (mêmes options) | Thème (facette) | « Thème principal, utilisé par la facette « Thème ». » |

Le `Select` des domaines reprend **exactement** le patron déjà utilisé pour le projet dans `AlbumForm:56-67` :

```php
Select::make('custom_properties.cat')
    ->label('Catégorie (onglets du catalogue)')
    ->options(fn (): array => Domain::query()
        ->orderBy('position')
        ->get()
        ->mapWithKeys(fn (Domain $d): array => [$d->slug => $d->getTranslation('name', 'fr')])
        ->all())
    ->searchable()          // recherche côté client : les options sont des chaînes, aucun JSON interrogé
    ->native(false)
    ->live()
    ->afterStateUpdated(function (?string $state, Set $set): void {
        // Les libellés d'onglet suivent le domaine choisi (la vue les lit dans
        // cat_label_fr / cat_label_en, cf. AlbumMediaPresenter §3.3).
        $domain = filled($state) ? Domain::query()->where('slug', $state)->first() : null;
        $set('custom_properties.cat_label_fr', $domain?->getTranslation('name', 'fr') ?? ($state === 'general' ? 'Général' : (string) $state));
        $set('custom_properties.cat_label_en', $domain?->getTranslation('name', 'en') ?? ($state === 'general' ? 'General' : (string) $state));
    })
```

### Section 3 — « Facettes libres »

| Champ | Widget | Libellé | Aide |
|---|---|---|---|
| `custom_properties.par` | `TagsInput` | Partenaires (codes) | « Un code par puce (ex. : avsi, fao). Facette « Partenaires ». » |
| `custom_properties.col` | `TagsInput` | Collections | « Séries thématiques (ex. : ecoles-2024). » |
| `custom_properties.use` | `TagsInput` | Usages | « À quoi la photo peut servir (ex. : rapport, site, reseaux). » |

`TagsInput` sans `->separator()` → la valeur stockée est bien un **tableau de chaînes** (`TagsInput.php:50-70`), ce que le présentateur attend (`$par`, `$col`, `$use`).

### Section 4 — « Mots-clés » (bilingues)

| Champ | Widget | Détail |
|---|---|---|
| `custom_properties.tags` | `Repeater` de 2 `TextInput` (`fr`, `en`) | `->columns(2)->addActionLabel('Ajouter un mot-clé')->reorderable()->defaultItems(0)` |

Le `Repeater` déshydrate en liste indexée (`Repeater.php:213`), soit exactement `[{"fr": …, "en": …}]` : c'est la forme lue par le présentateur (recherche plein texte) **et** par le nouveau code `data-tags`/`.vtg` (correctif D9 du lot B).

### Section 5 — « Source & crédit »

| Champ | Widget | Validation | Aide |
|---|---|---|---|
| `custom_properties.src` | `TextInput` | `->url()->maxLength(255)` | « Page d'origine de la photo (article, rapport). » |
| `custom_properties.source_fr` | `TextInput` | `maxLength(120)` | « Crédit affiché dans la visionneuse. » |
| `custom_properties.source_en` | `TextInput` | `maxLength(120)` | « Vide = crédit FR. » |

### Section 6 — « Technique (renseigné automatiquement) »

| Champ | Widget | Détail |
|---|---|---|
| `custom_properties.w` | `TextInput` | `->numeric()->disabled()->dehydrated()` |
| `custom_properties.h` | `TextInput` | `->numeric()->disabled()->dehydrated()` |
| `custom_properties.ori` | `TextInput` | `->disabled()->dehydrated()` |

`->disabled()` = l'admin ne les modifie pas ; `->dehydrated()` = **les valeurs sont quand même réenregistrées** (sinon elles seraient effacées à chaque sauvegarde — voir §6). `helperText` : « Renseigné au téléversement : la visionneuse réserve la place de l'image avant son chargement. »

**Bilan de couverture** : le formulaire couvre **18 clés** (`w, h, ori, title_fr, title_en, year, lieu, cat, cat_label_fr, cat_label_en, th, src, source_fr, source_en, par, col, use, tags`). Seules `project_fr` / `project_en` ne sont pas écrites : elles sont **dérivées du projet** par le présentateur (`AlbumMediaPresenter:78-85`) et n'ont pas à être dupliquées.

---

## 4. L'onglet — `PhotosRelationManager`

```php
class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'media';          // Album::media() (Spatie)
    protected static ?string $title = 'Métadonnées des photos';
    protected static ?string $modelLabel = 'photo';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder =>
                $query->where('collection_name', 'photos'))    // la galerie ne lit que cette collection
            ->columns([ … ])
            ->defaultSort('order_column')
            ->emptyStateHeading('Aucune photo dans cet album')
            ->emptyStateDescription('Téléversez d\'abord des photos dans « Photos de l\'album », ci-dessus, puis complétez ici leurs métadonnées.')
            ->recordActions([ EditAction::make()…, DeleteAction::make()… ]);
    }
}
```

**Colonnes**

| Colonne | Type | Détail |
|---|---|---|
| Réf. | `TextColumn` badge | `->state(fn (Media $r) => 'OAAT-'.str_pad((string) $r->id, 4, '0', STR_PAD_LEFT))` — **la même référence que la galerie publique**, pour faire le lien |
| Aperçu | `ImageColumn` | `->state(fn (Media $r) => $r->getUrl('thumb'))->height(48)->width(64)` (`SpatieMediaLibraryImageColumn` est inutilisable ici : la ligne est un `Media`, pas un modèle porteur de médias) |
| Titre (FR) | `TextColumn` | `->state(fn (Media $r) => (string) $r->getCustomProperty('title_fr', ''))->placeholder('(titre de l\'album)')` |
| Catégorie | `TextColumn` badge | `custom_properties.cat` |
| Année | `TextColumn` | `custom_properties.year` |
| Métadonnées | `TextColumn` badge | « Complet » / « À compléter » selon que `title_fr` est rempli (`->color(...)` `success` / `warning`) |
| Fichier | `TextColumn` | `file_name`, `->toggleable()` |

**Actions**

- `EditAction` → `->form(MediaMetadataForm::components())`, `->modalWidth('4xl')`, `->modalHeading(fn (Media $r) => 'Métadonnées — OAAT-xxxx')`, plus la parade JSON décrite au §6.
- `DeleteAction` → `->label('Supprimer la photo')` (Spatie supprime la ligne **et** les fichiers via `MediaObserver`).

**Filtres** (requêtes sur chemin JSON MySQL, `custom_properties->cat`) : `SelectFilter` « Catégorie », `SelectFilter` « Année », `TernaryFilter` « Métadonnées » (« À compléter » / « Complètes »).

**Hors périmètre volontaire** : pas de réordonnancement ici — l'ordre reste géré par le glisser-déposer du champ « Photos » de l'album (une seule source de vérité pour `order_column`).

---

## 5. Auto-remplissage de `w`, `h`, `ori` au téléversement

Dans `AlbumForm`, sur le champ existant `SpatieMediaLibraryFileUpload::make('photos')` :

```php
->customProperties(function (TemporaryUploadedFile $file): array {
    // §3.3 — la visionneuse réserve la place de l'image (data-w / data-h)
    // avant même que le navigateur ne l'ait chargée : on fige donc les
    // dimensions d'origine au moment du téléversement.
    $size = $file->dimensions();                    // [largeur, hauteur, …] ou false

    if (! is_array($size) || ! isset($size[0], $size[1])) {
        return [];                                  // fichier non mesurable : on laisse le repli 800×600 du présentateur
    }

    [$w, $h] = [(int) $size[0], (int) $size[1]];

    return ['w' => $w, 'h' => $h, 'ori' => $w >= $h ? 'landscape' : 'portrait'];
})
```

- S'applique **aux nouveaux fichiers uniquement** (le plugin pose les propriétés à la création du média : `SpatieMediaLibraryFileUpload.php:150`), donc les photos déjà en base ne sont pas touchées.
- `dimensions()` utilise `@getimagesize()` : aucun risque d'exception (vérifié).
- `ori` respecte les deux valeurs attendues par le présentateur (`landscape` / `portrait`), et l'upload est déjà contraint par `->image()`.

---

## 6. Le point délicat — comment Filament écrit dans le JSON (et la parade)

C'est **le** risque technique de ce chantier, je le traite explicitement.

1. À l'enregistrement, Filament déshydrate les champs selon leur **chemin d'état** et reconstruit un tableau **imbriqué** (`data_set($state, 'custom_properties.title_fr', …)`), puis la page/action fait `$record->update($data)` (`EditRecord.php:281-284`, `EditAction.php:107`).
2. Conséquence : la colonne `custom_properties` est **remplacée en bloc** par ce que le formulaire connaît. Une clé absente du formulaire serait **silencieusement perdue**.
3. D'où les deux garde-fous retenus :
   - **Couverture complète** : le formulaire expose **toutes** les clés du §3.3 que l'UI doit écrire, y compris `w/h/ori` (en `disabled()` **mais `dehydrated()`**, sinon ces trois valeurs disparaîtraient à la première édition de métadonnées).
   - **Fusion défensive** dans l'action, pour qu'aucune clé posée ailleurs (aujourd'hui par le téléversement, demain par une autre brique) ne soit écrasée :

```php
EditAction::make()
    ->form(MediaMetadataForm::components())
    ->using(function (array $data, Model $record): void {
        // Filament remplace la colonne JSON entière : on réinjecte les clés
        // existantes que le formulaire ne connaît pas (w/h/ori au téléversement,
        // ou toute clé ajoutée ultérieurement). La notification de succès et le
        // reste du traitement de l'action sont, eux, conservés.
        $data['custom_properties'] = array_merge(
            (array) $record->custom_properties,
            is_array($data['custom_properties'] ?? null) ? $data['custom_properties'] : [],
        );

        $record->update($data);
    })
```

   (`using()` ne remplace que l'étape `$record->update($data)` du `process()` par défaut — vérifié dans `EditAction.php:66-107` ; l'injection se fait par le **nom** du paramètre `record`, donc elle est fiable.)

**Étape 0 du chantier (10 min, avant d'écrire tout le formulaire)** : un test Livewire minimal (2 champs) qui enregistre puis relit `custom_properties` — c'est la preuve du comportement ci-dessus sur le modèle `Media`. Si la forme déshydratée s'avérait différente, c'est à cet endroit que je l'ajusterais, avant de construire les 18 champs.

---

## 7. Chaîne de bout en bout (ce que ça change côté public)

```
Admin : onglet « Métadonnées des photos » (modale)
   ↓ enregistre
media.custom_properties = { title_fr: "Puits de Karhale", cat: "eau", cat_label_fr: "Eau & assainissement", tags: [{fr:"puits",en:"well"}], … }
   ↓
AlbumMediaPresenter::toHash()  (repli projet/album si une clé manque)
   ↓ hash $m
_galerie_media.blade.php  → data-tf, data-cat, data-tags, data-w/data-h, data-ori, data-dl …
   ↓
oaat.js §23 : catalogue, facettes, tri, visionneuse, puces .vtg (correctif D9), téléchargement OAAT-xxxx.ext (D7)
```

C'est exactement la dette **D1** du mémoire (« les `data-*` n'ont aucune source d'écriture ») qui est soldée : après ce chantier, **chaque attribut du contrat DOM §3.1 devient saisissable**, plus seulement déduit.

---

## 8. Les décisions que je te laisse trancher (avec ma recommandation)

| # | Question | Options | Ma reco |
|---|---|---|---|
| **D-cat** | `cat` / `th` : d'où viennent les libellés d'onglet ? | (a) `Select` restreint au domaine du projet + « general », **aucun libellé stocké** (le présentateur dérive, toujours frais) — (b) `Select` de **tous** les domaines + `cat_label_fr/en` en `Hidden` auto-remplis | **(b)** : garde la liberté de classement prévue au §3.3, tout en garantissant des onglets cohérents |
| **D-req** | `title_fr` obligatoire ? | (a) `required()` — (b) facultatif + badge « À compléter » dans la liste | **(b)** : on ne bloque pas une correction rapide, et le repli « titre de l'album » évite tout trou côté public |
| **D-tech** | `w`/`h`/`ori` | (a) auto au téléversement + lecture seule — (b) saisie manuelle | **(a)** (valeur réelle, zéro saisie) — c'est ce que décrit le §5 |
| **D-lieu** | `lieu` : code libre ou liste ? | (a) `TextInput` libre (code court) — (b) `Select` alimenté par les lieux déjà utilisés | **(a)** pour démarrer (aucun référentiel n'existe aujourd'hui) ; (b) plus tard si les codes se multiplient |

Et une question de périmètre : **faut-il aussi une ressource globale « Métadonnées des photos »** (liste de toutes les photos du site, filtrable sur « sans métadonnées ») en plus de l'onglet album ? Ma reco : **non dans un premier temps** (l'onglet album suffit et évite de dupliquer l'autorisation d'un modèle non applicatif) — je peux l'ajouter ensuite si le besoin transversal se confirme.

---

## 9. Ordre d'exécution et validation

1. **Étape 0 — preuve technique** : `PhotosRelationManager` minimal (aperçu + titre) + `EditAction` avec 2 champs ; test Livewire : la modale écrit bien `custom_properties.title_fr` **sans** effacer `w/h/ori` (fusion active). → si OK, on continue.
2. **`MediaMetadataForm`** complet (18 champs, 6 sections) selon le §3.
3. **`PhotosRelationManager`** complet : colonnes, filtre, `emptyState`, suppression, `modifyQueryUsing('collection_name = photos')`.
4. **`AlbumResource::getRelations()`** → l'onglet apparaît sur « Modifier un album ».
5. **`AlbumForm`** : `->customProperties(...)` (dimensions) — §5.
6. **Validation** : `vendor/bin/pint --test` (ou `php-cs-fixer` selon le projet) sur les fichiers touchés ; `php artisan view:cache` ; `php artisan about`/boot du panneau ; **test Feature** `AlbumMetadataTest` : `Livewire::test(PhotosRelationManager::class, ['ownerRecord' => $album, 'pageClass' => EditAlbum::class])` → `callTableAction(EditAction::class, $media, ['custom_properties' => [...]])` puis assertions sur `custom_properties` (écriture + préservation de `w/h/ori`), et **preuve de bout en bout** : le HTML de `/galerie` porte bien les `data-*` correspondants.
7. **Mémoire** : `Implémentation_Album.md` §6.F (plan → réalisé), D2 soldée, décisions D-cat/D-req/D-tech/D-lieu consignées, `PATTERNS.md` si une convention nouvelle mérite d'y figurer (notation pointée JSON + `customProperties()` au téléversement).

**Ce que je ne fais pas** dans ce chantier : aucune migration, aucun changement du présentateur ni du JS, aucun réordonnancement dans l'onglet, aucune ressource globale (sauf si tu la demandes), et pas de modification de la galerie publique (le lot B est terminé et validé : `view:cache` OK, `data-tg` = FR exact, filmstrip en `loading="lazy"`).

---

**Il me faut juste ton feu vert** (et tes arbitrages sur D-cat / D-req / D-tech / D-lieu, ou « tes recos » pour aller au plus vite) : dès que tu valides, j'exécute les étapes 0 → 7 dans cet ordre.