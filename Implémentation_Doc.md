# Implémentation — Page « Documents »

> Mémoire d'implémentation. **À mettre à jour à la fin de chaque étape.**
> Conventions : voir `PATTERNS.md`.

## 1. Objectif
Migrer la maquette `Documents.html` vers la page publique `documents.index`
(`DocumentController` + vue + partials + JS `public/js/oaat.js §29`).

## 2. Modèle de données (état réel)
Table `documents` : `id`, `title` (JSON, traduisible FR/EN), `type`
(`DocumentType`, nullable), **`theme` (`DocumentTheme`, nullable)**, `published_at`
(nullable, index), timestamps. Média Spatie : collection `file` (singleFile, `public`).
**Encore absent : `description`** (ajout « à la demande du client ») et `pages`.

## 3. Contrat DOM de la maquette (cible Phase 3/4)
- Héro : titre + intro.
- `#tt .tb[data-c]` onglets catégories (`.cnt` = compteur), barre sticky `#sn`.
- `#q` recherche, `#th` thème, `#rs` reset, `#rc` compteur,
  `#so` tri (`rec`/`az`/`type`/`big`), `.vb[data-v]` bascule grille/tableau.
- `#dl[data-view]` conteneur ; `article.doc#dN` portant
  `data-id`, `data-type`, `data-theme`, `data-sz`, `data-title`, `data-q`.
- `.th` en-tête tableau, `#em` état vide (+ `.emc`), `.cp` copier lien,
  `#dpg` pagination (`#dpr`, `#dpp`, `.dpn[data-p]`, `#dpx`), `#cpi`.
- JS §29 : filtres `q`/`type`/`th`, tri, pagination (PS = 9), bascule de vue
  (localStorage `oaat-docview`), lien direct `#dN`.

## 4. Fait — Phase 2 (contrôleur + thème) ✅
- `DocumentType::getLabelFor(string $locale)` (FR/EN).
- **`App\Enums\DocumentTheme`** : `Institution`/`inst`, `Compliance`/`conf`,
  `Rights`/`droits` — HasLabel + HasColor + `getLabelFor`.
- Migration `2026_12_06_120000_add_theme_to_documents_table` (nullable, après `type`).
- `Document` : `theme` ajouté à `#[Fillable]` et aux `casts()`.
- Filament : Select `theme` (formulaire) + colonne badge + filtre (tableau).
- `DocumentSeeder` : `inst` (rapport), `conf` (attestation), `inst` (étude).
- `DocumentController@index` : catégories (`DocumentType`) + thèmes (`DocumentTheme`)
  avec compteurs SQL ; années ; compteurs globaux (`total`, `years`,
  `annee_debut`, `annee_fin`) ; par document → `typeValue`, `typeLabel`,
  `themeValue`, `themeLabel`, `titleSlug`, `searchableText`, `file_url`,
  `file_format`, `file_size`, `file_name`, `file_extension`, `display_year`.
- `Page::SYSTEM_SLUGS` += `documents` ; `PageSeeder` += page `documents`.
- `resources/views/pages/documents-index.blade.php` : squelette
  (`_hero_simple` + placeholder `#feed`).
- Tests : `DocumentIndexTest` (8 ✓), `DocumentResourceTest` (8 ✓).
- Bug corrigé : `_hero_simple` exige `$crumb` (repli si titre vide).

### Phase 3 — partials + page ✅
- `partials/_documents_filters.blade.php` : barre `#sn` sticky (`top-[60px]`,
  comme actualités/partenaires) + onglets `#tt` `.tb[data-c]` + `.cnt`
  (libellés/compteurs depuis `$categories`, onglet « Tous » actif, cases à 0
  `disabled` + `opacity-40 pointer-events-none`).
- `partials/_documents_feed.blade.php` : outils (`#q`, `#th` depuis `$themes`,
  `#rs`, `#rc`, `#so`, `.vb` grille/tableau), `#dl[data-view="grid"][data-ps]`
  + `.th`, `@forelse` `article.doc#d{id}` (data-id/type/theme/sz/title/q,
  aperçu placeholder SVG portant le format, `.cp`, actions download/online),
  `#em` (+ `.emc`), `#dpg` (`#dpr`, `#dpp`, `@for` `.dpn[data-p]`, `#dpx`).
- `pages/documents-index.blade.php` : `#sf` = `@include` filtres + feed ; héro conservé.
- `DocumentController` : ajout `published_label` (date localisée Carbon),
  `file_format_label`, `file_size_label` (Ko/Mo), `$perPage`, `$totalPages`.
- `config/oaat.php` : `documents.per_page = 9` (pagination dynamique §19.3).
- Tests : `DocumentIndexTest` 8 ✓ / 68 assertions (assertions du contrat DOM).

### Phase 4 — JS `oaat.js §29` ✅
- `public/js/oaat.js` §29 (dernier bloc, après §28) : indexation des `article.doc`
  (data-id/type/theme/sz/title/q) et état `dS` (q/type/th/sort/view/p).
- Filtres : recherche `#q` (`nz()` — sans accent, comme `data-q`), thème `#th`,
  onglets `#tt .tb[data-c]` (recalcul des `.cnt`, désactivation à 0) ; tri `#so`
  (`rec`/`az`/`type`/`big` — ordre des types = ordre des onglets serveur) ; bascule
  de vue `.vb` mémorisée dans `localStorage['oaat-docview']` ; `#rs` et `.emc`.
- Pagination : `PS` lu dans `#dl[data-ps]` (config, PATTERNS §19.3), `#dpr`, `.dpn`,
  `#dpp`/`#dpx` (disabled + `opacity-40`) ; vue tableau et en-tête `.th` réservés à
  ≥ 1024 px (revérifié au `resize`).
- Lien direct `#dN` : au chargement et sur `hashchange` (page recalculée + anneau
  `ring-4 ring-ochre/50` pendant 2800 ms) ; `.cp` recopie `…#d{id}` (prime sur §18
  dont le fragment serait `#{id}` seul).
- Aucun `data-en` ajouté : libellés via `L(fr, en)` (PATTERNS §19.4).
- Tests : `DocumentIndexTest` = 9 ✓ (dont le verrouillage du contrat §29).

### Phase 5 — héro + sections de fin de maquette ✅
- `partials/_documents_hero.blade.php` (nouveau) : bloc clair de la maquette
  (`Documents.html` l.180-204) — fil d'Ariane `Accueil › Documents`, ligne
  d'aperçu (« Centre de documentation · N documents · formats présents »), `h1`
  et chapeau à filet ochre. **Remplace** `_hero_simple` (le héro sombre + ses
  2 compteurs ne sont pas dans la maquette).
- `partials/_documents_extra.blade.php` (nouveau) : les **deux sections de fin**
  regroupées dans un seul partial — « Autres ressources » (l.416-444 : 3 cartes
  vers `projets.index`, `galerie.index`, `actualites.index`) et « Un document est
  introuvable ? » (l.446-457 : ancre `#aide`, bouton `mailto:` alimenté par
  `Setting::email`, repli maquette).
- `DocumentController` : `$formatsLabel` (extensions réellement présentes — la
  maquette annonce « PDF, RTF, JPG ») et `$compteursProjets` (un seul comptage
  SQL groupé par statut → carte Projets).
- Aucun `data-en` ajouté (§19.4) ; textes via `$t()`.

## 5. Décisions prises
- Catégories = valeurs de l'enum `DocumentType` (`rapport`, `attestation`,
  `etude`, `politique`, `formulaire`, `autre`) — **pas** les codes de la
  maquette (`pres`/`legal`/`admin`/`rapport`/`ref`).
- Thème = enum `DocumentTheme` (`inst`/`conf`/`droits`) — alimente le filtre `#th`.
- `searchableText` (data-q) et `titleSlug` (data-title) sont **normalisés sans
  accent** (`Str::lower(Str::ascii(...))`) pour coïncider avec `nz()` côté client.
- Aucun `data-en` (PATTERNS §19.4) : traductions via `$t()` serveur.
- Replis obligatoires (PATTERNS §19.2) sur toute donnée affichée.

## 6. Reste à faire (hors Phase 2)
- `description` : **à ajouter à la demande du client** (colonne traduisible,
  Filament, seeder) → à intégrer ensuite dans `searchableText`.
- `pages` : non prévu (la maquette ne l'affiche que pour un seul document).

## 7. Étapes suivantes
- ✅ Phase 3 : partials `_documents_filters` + `_documents_feed` + page (fait).
- ✅ Phase 4 : JS `oaat.js §29` (fait) — filtres q/type/th, tri, pagination `PS`
  lue dans `#dl[data-ps]`, vue grille/tableau via `oaat-docview`, lien direct `#dN`.
- ✅ Phase 5 : héro `_documents_hero` + bas de page `_documents_extra` (fait) —
  toutes les sections de la maquette `Documents.html` sont désormais présentes.
- Reste (hors maquette) : colonne `description` (ajout à la demande du client).
- Bonus Phase 4 : correction du défaut documenté P8 (`§27` partenaires lisait encore
  `PS=4` en dur au lieu de `#gr[data-ps]`).
