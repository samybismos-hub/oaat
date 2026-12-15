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
| 5. `AlbumSeeder` | photos de démo + métadonnées (**§6.C**) | ⏳ à faire |
| 6. Tests | `GalerieIndexTest` (**§6.D**) | ⏳ à faire |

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
| `AlbumMediaPresenter` | ✅ `toHash()` — correctifs **D6/D7/D8** appliqués (15/12/2026) ; reste la doc `ori` (§5.4) |
| `config('oaat.galerie.collection_palette')` | ✅ 10 teintes |
| `Route GET /galerie` (`galerie.index`) | ✅ Pointe sur `GalerieController@index` |
| `Route GET /galerie/{slug}` (`galerie.show`) | ❌ **`GalerieController@show()` n'existe pas** (aucune méthode, aucune vue `galerie-show`) → 500 si visitée |
| `oaat.js` §23 | ✅ Filtre, trie, visionneuse — **ne s'active que si `#gr` + `figure.ph`** existent |
| `layouts.app` | ✅ `@stack('scripts')`, `main`, `#pg`/`#up`/`#ts` — **pas** de `data-mailto` (décision : aucun envoi d'e-mail, cf. §6.A5) |
| `AlbumSeeder` | ❌ 1 album, **0 photo** (`Album::count()=1`, `Media::count()=0`) |
| `AlbumForm` / `AlbumResource` | ⚠️ Upload de photos + titre/slug/projet ; **aucune métadonnée** |
| `GalerieIndexTest` | ❌ Absent (`tests/Feature/` ne contient que `AlbumResourceTest`) |

### 5.2 Dettes

- **D1** : `custom_properties` vides → `<figure>` sans `data-*`. Emplacement retenu : colonne JSON `media.custom_properties` (schéma désormais **documenté au §3.3**).
- **D2** : Pas d'UI Filament pour les métadonnées (hors périmètre) → **conséquence à assumer** : en production, aucune clé de §3.3 n'a de source d'écriture ; la page fonctionnera par replis (projet/album) ou restera vide (`lieu`, `par`, `col`, `use`, `tags`, `src`).
- **D3** : Refactorisé : `AlbumMediaPresenter::toHash()` extrait du contrôleur. ✅
- **D4** : `Setting::current()` transmis comme les autres contrôleurs publics — or la vue ne consomme `$settings` nulle part (la piste `data-mailto` est **abandonnée**, cf. D10).
- **D5** : Seeder sans photo → impossible de démontrer facettes/visionneuse.
- **D6** ✅ **Corrigé (15/12/2026)** : repli `cat = 'general'` (« Général »/« General ») dans `AlbumMediaPresenter` + `->filter()` sur `$categories` dans le contrôleur. L'onglet fantôme `data-c=""` (2 occurrences au rendu) ne peut plus apparaître.
- **D7** ✅ **Corrigé (15/12/2026)** : `dl` = `OAAT-0001.<ext>` (`pathinfo($media->file_name)` — la table `media` n'a **pas** de colonne `extension`) → `#vd.download` reçoit bien un nom de fichier.
- **D8** ✅ **Corrigé (15/12/2026)** : `q` couvre désormais `tf te ref lieu pfr pen par col use tags`, normalisé par `Str::ascii()` → `lower()` → ponctuation remplacée par un espace → `squish()`. Corrige au passage la **perte des accents** (l'ancien `replaceMatches` transformait « école » en « cole », que `nz()` ne pouvait plus retrouver).
- **D9** ✅ **Corrigé (15/12/2026)** : `data-tg` porte le **FR exact** de `data-tags` (`$tag['fr'] ?? clé`, **jamais** `slug`) et le libellé visible est traduit (`$t($tagFr, $tagEn)`).
- **D10** ✅ **Arbitré + corrigé (15/12/2026)** : **aucun envoi d'e-mail** dans le projet — tous les contacts passent par la page contact. `MAILTO`, `reqLink` et `mailtoSel` supprimés de `oaat.js` §23 ; `#vq` (visionneuse) et `#treq` (panier) = liens statiques vers `route('contact', ['locale' => $locale, 'objet' => 'i'])`. Aucun `data-mailto` ajouté au `<body>`.
- **D11** : libellés de facettes = **slugs bruts** (décision assumée) — ✅ **filmstrip corrigé (15/12/2026)** : vignettes `#vfl` en `loading="lazy"` + `alt` traduit (la visionneuse est masquée au chargement, le JS ne lit que `.fs[data-id]`).
- **D12** : §30 (`dmApply`) réécrit les liens `.sh` sans `href` en `mailto:?subject=…` (partage par e-mail, pages documents/domaines) — **hors galerie**, non touché par le lot A : à trancher si la règle « aucun envoi d'e-mail » s'y applique aussi.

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
| **§23 inerte en production** | `Album::count()=1`, `Media::count()=0` → `#gr` vide → garde `if(GR&&PHs.length)` non franchie |
| Onglet fantôme | `grep -o 'data-c="[^"]*"' | sort | uniq -c` → `2 data-c=""`, `1 data-c="sante"` |
| Aucun envoi d'e-mail dans §23 | `grep -n 'MAILTO\|mailtoSel\|reqLink' public/js/oaat.js` → vide ; `#vq`/`#treq` = page contact (15/12/2026) |
| `.vtg` conformes (D9) | `data-tg` = `$tagFr` (le FR de `data-tags`) et libellé `$t()` ; plus aucune trace de `slug` dans `data-tg` (15/12/2026) |
| Filmstrip différé (D11) | `#vfl img` → `loading="lazy"` + `alt` traduit ; JS §23.9 ne lit que `.fs[data-id]` |
| §23 n'affecte aucune autre page | `grep -rn 'class="ph' resources/views/` hors `_galerie_*` → vide |
| `galerie.show` orpheline | `php artisan route:list --path=galerie` → 2 routes ; contrôleur = `index()` seulement |
| Conversions d'image possibles | `php -m` → `gd`, `exif` → intervention/image v3 (embarqué dans medialibrary 11) générera `thumb`/`card` |

### 5.5 Critères de recette (à vérifier une fois le seeder en place)

1. `/fr/galerie` et `/en/galerie` → 200, titres/meta corrects, aucune donnée en dur non traduite.
2. `≥ 1` `figure.ph` rendue, chaque figure portant **les 21 attributs** du §3.1.
3. Filtres fonctionnels : recherche, onglets, cases, double curseur années, chips, collections, tri, densité, vues mosaïque/grille/liste.
4. Visionneuse : ouverture (clic, `#sl0`, `#gN` en URL), navigation clavier, filmstrip, sélection (`oaat-sel`), téléchargement nommé `OAAT-0001.jpg`.
5. Aucun onglet/chip à libellé vide (D6), aucun `data-en` dans le HTML.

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

### C. `AlbumSeeder` — débloquer la démonstration (D1/D5)

1. Générer à la volée 3 albums (dont **un rattaché à un projet** pour démontrer onglets/collections) et ~12 photos.
2. Images de démo **créées par GD** (`imagecreatetruecolor` + `imagejpeg`, 1600×1200 et 1200×1600 pour les deux orientations) dans `storage/app/demo-galerie/` si absentes → `addMedia(...)->usingFileName("OAAT-0001.jpg")->withCustomProperties([...])`.
3. Renseigner les clés du **§3.3** (au minimum `title_fr/_en`, `w`, `h`, `ori`, `cat`, `th`, `lieu`, `year`, `par`, `col`, `use`, `tags`) — **jamais** `ref`/`q`/`card`/`thumb`/`dl` (calculés).
4. Idempotence : conditionner sur `Media::count()` (et non `Album::count()`) — sinon le seeder actuel ne fera rien, un album existant déjà.
5. Mettre à jour `PATTERNS.md` §194 (`Médias galerie`) avec le renvoi au §3.3.

### D. Tests — `tests/Feature/GalerieIndexTest.php`

1. `GET /fr/galerie` et `/en/galerie` → 200 + titres attendus.
2. Hooks du §3.2 : chaque ID/classe requis présent (liste du §3.2).
3. Figure servie : les 21 attributs du §3.1 présents (avec un média réel semé : `Album::factory()`/`addMedia` + `custom_properties`).
4. Non-régression : **aucun** `data-en`, **aucun** onglet/chip à libellé vide (D6), `data-dl` = `/^OAAT-\d{4}\.\w+$/`.
5. Hors-ligne : les tests ne doivent **pas** dépendre du réseau (pas d'`addMediaFromUrl`).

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
| **UI Filament des métadonnées (D2)** | (a) RelationManager « Photos » sur la fiche album ; (b) Resource globale `MediaResource` ; (c) les deux — **plan §6.F proposé le 15/12/2026, en attente d'arbitrage** |
| `w`/`h`/`ori` | (a) **auto** au téléversement (`getimagesize` + `customProperties()`), affichés en lecture seule ; (b) saisie manuelle |
| `cat` / `th` | (a) `Select` des domaines (slug) + libellés dérivés ; (b) saisie libre |

### F. UI Filament des métadonnées photo (D2) — ⏳ **plan proposé, en attente d'arbitrage (15/12/2026)**

Objectif : donner une **source d'écriture** aux clés du §3.3 (aujourd'hui seuls les
replis projet/album alimentent la vue). Contraintes constatées : Filament **^5.8** +
`filament/spatie-laravel-media-library-plugin` **5.8.4** sont installés ;
`SpatieMediaLibraryFileUpload::customProperties()` accepte une **Closure** (valeurs
calculées **par fichier** au téléversement).

**Recommandation** : un **RelationManager** (relation `media`, filtrée sur
`collection_name = 'photos'`) monté sur `EditAlbum`, alimenté par un formulaire
réutilisable `MediaMetadataForm::components()` (même convention que `AlbumForm`) :

| Section | Champs Filament | Clés §3.3 |
|---|---|---|
| Identité | `TextInput` FR / EN, année (4 chiffres), lieu | `title_fr`, `title_en`, `year`, `lieu` |
| Classement | `Select` domaine (`cat`), `Select` domaine (`th`), `TagsInput` | `cat`, `th`, `col`, `use`, `par` |
| Source | `TextInput` URL + 2 `TextInput` crédit | `src`, `source_fr`, `source_en` |
| Mots-clés | `Repeater` de 2 `TextInput` (fr/en) | `tags` |
| Technique | `w`, `h`, `ori` **auto** au téléversement, affichés en lecture seule | `w`, `h`, `ori` |

**Risque à valider avant écriture (spike court)** : édition de clés JSON par
notation pointée (`custom_properties.title_fr`) dans un formulaire Filament v5 sur
le modèle `Media` (comportement documenté, mais à prouver ici avant d'écrire l'UI).


