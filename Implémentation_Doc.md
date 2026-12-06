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
- Phase 3 : partials `_documents_filters` + `_documents_feed`.
- Phase 4 : JS `oaat.js §29`.
