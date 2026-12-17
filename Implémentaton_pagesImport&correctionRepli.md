Décision A verrouillée. Voici le plan définitif, prêt à exécuter.

# Plan arrêté — « Organisation » au même contrat que Projets/Domaines

## Décision d'architecture (actée)

**Squelette (`App\Support\Pages\SystemPages`) = identité + SEO uniquement. Faits client = `database/data/client/pages.json` via `oaat:import-client`.**

Clés autorisées dans `SystemPages` : `slug`, `title`, `meta_title`, `meta_description`. **`body` vide** pour `organisation`. Toute autre clé est interdite et le sera par test.

Cible exacte (≈ 115 lignes au lieu de 265) :

```php
[
    'slug' => 'organisation',
    'title' => ['fr' => "L'Organisation", 'en' => 'The Organisation'],
    'meta_title' => ['fr' => "L'Organisation — OAAT", 'en' => 'The Organisation — OAAT'],
    'meta_description' => [
        'fr' => "Présentation de l'OAAT : son histoire, son fondateur, sa reconnaissance officielle et ses zones d'intervention.",
        'en' => "About OAAT: its history, founder, official recognition and areas of intervention.",
    ],
],
```

`projets` / `domaines` / `partenaires` / `actualites` / `documents` : on retire `competences` (domaines) et on conserve exactement le contrat actuel. `accueil` : `body` conservé (institutionnel générique, 2 paragraphes).

---

## Lot 0 — Sécurité (aucune écriture applicative)

- `mysqldump` de la base dev + `tar czf` de `storage/app/public`.
- `php artisan migrate:status` (doit être propre).

## Lot 1 — Canal d'import `pages` (public strictement inchangé)

| Fichier | Contenu |
|---|---|
| `app/Support/Import/ClientContentException.php` | `RuntimeException` + `file()`, `record()`, `field()` → `pages.json[organisation] (champ « zones ») : page absente — lancez oaat:pages provision` |
| `app/Support/Import/ClientContentImporter.php` | `import(string $directory, bool $dryRun = false): array<string, array{created:int, skipped:int, filled:int}>`. Phase A lecture/validation **zéro écriture** ; phase B `DB::transaction()` (ou `beginTransaction`+`rollBack` en dry-run). Pages traitées **avant** les autres entités (FK indépendantes). |
| Sémantique pages | Pour chaque slug du JSON : la page **doit exister** (sinon exception avant écriture) ; puis **par champ éditorial et par locale** : n'écrire que si la valeur courante est vide (`''`, `[]`, `null`). `slug`, `title`, `meta_*` **jamais** touchés. Aucune écriture de média. |
| `database/data/client/pages.json` | Généré **depuis la base dev** (exporteur), pas recopié à la main. Forme : `{ "organisation": { "body": {...}, "vision": {...}, "mission": {...}, "timeline": {...}, "recognitions": {...}, "zones": {...} }, "domaines": { "competences": {...} } }` — en-tête de fichier : *« Contenu de référence à valider par le client. Import unique, ne remplit que les champs vides. »* |
| `app/Console/Commands/ImportClientContentCommand.php` | `oaat:import-client {--dry-run} {--force} {--path=}` ; code de sortie non nul si exception/validation |
| `app/Console/Commands/ExportClientContentCommand.php` | `oaat:export-client {--path=database/data/client} {--pages}` ; sérialise `Page` (hors `id`, `slug` conservé, `*_at` exclus), écriture atomique `.tmp` + `rename` |
| `database/seeders/ImportClientSeeder.php` | Propriétés déclarées `public bool $force = false;` `public ?string $directory = null;` ; manifeste `storage/app/imports/client-content.json` ; **pas** dans `DatabaseSeeder` |
| `tests/Fixtures/client/pages.json` + `tests/Feature/PageContentImportTest.php` | 6 tests (voir matrice) |

**Point de contrôle** : `php artisan test --filter=PageContentImportTest` vert, puis sur la base dev déjà remplie → `oaat:import-client` doit afficher `created=0, filled=0, skipped=n`.

## Lot 2 — Allègement `SystemPages` + requalification des tests

1. `app/Support/Pages/SystemPages.php` : entrée `organisation` réduite comme ci-dessus ; suppression `competences` de `domaines` ; docblock réécrit (« squelette structurel ; aucun fait client ; voir PATTERNS §20 »).
2. `SystemPageProvisionTest` :
   - `test_les_migrations_seules_creent_les_sept_pages_systeme` — inchangé ;
   - routes 200 FR/EN après migration seule — inchangé ;
   - ⨯ `test_la_migration_amorce_le_contenu_de_reference_complet…` → `test_la_migration_n_amorce_aucun_fait_client` : `timelineFor/recognitionsFor/zonesFor === []`, `visionFor/missionFor/bodyFor === ''`, `competencesFor === []`, **mais** `title` et `meta_description` non vides ;
   - ➕ `test_le_squelette_ne_contient_que_des_cles_de_structure` : whitelist de clés sur `SystemPages::definitions()` (verrou anti-retour du blob) ;
   - ➕ `test_organisation_a_le_meme_contrat_que_projets` : `array_diff(array_keys(org), array_keys(projets)) === []` ;
   - seeder/source unique, idempotence, `check`, rollback — inchangés.
3. `OrganisationPageTest` : helper `withReferenceContent()` (fixture de ~25 lignes dans le test, `setTranslation` + `save`) utilisé par les tests de rendu ; les 10 assertions de comportement (gating `$has`, sous-nav, fondateur, identité, SEO) sont conservées telles quelles. Le test SEO part de la fixture, pas du bootstrap.
4. `PageSeeder` (dev/CI) : après les `updateOrCreate`, appelle `ClientContentImporter` sur `database/data/client` ⇒ `migrate:fresh --seed` reste visuellement complet.
5. ➕ `test_migration_puis_import_produit_la_page_complete` (chemin prod réel, dans `PageContentImportTest`) : `RefreshDatabase` → `oaat:import-client --path=tests/Fixtures/client` → `/fr/organisation` affiche présentation + vision + timeline + zones.
6. **Aucune migration de données** : les bases en service (dev incluse) gardent leur contenu ; vérifier que `migrate` puis `import` sur dev = `0` écriture.

**Point de contrôle** : `SystemPageProvisionTest|OrganisationPageTest|PageContentImportTest` verts ; `/fr/organisation` et `/en/organisation` rendent le contenu **existant en base** (inchangé visuellement en dev).

## Lot 3 — Fin des replis éditoriaux (règle §5)

| Fichier | Correction |
|---|---|
| `partials/_hero_simple.blade.php:46` | `@if($heroTitle !== '')` … `@else` supprimé (titre vide = pas de `<h1>` fallback inventé) |
| `pages/organisation.blade.php:18,22` | meta = `seoTitle()` / `seoDescription()` seuls, plus de `?:` éditorial |
| `pages/projets-show.blade.php:600` | Interlocuteur = `TeamMember::where('is_founder', true)` + email `Setting` ; ligne **absente** si pas de fondateur |
| `partials/_organisation.blade.php:219` | « Treize zones… » → nombre **calculé** (`array_sum(array_map('count', $zones))`) ou phrase sans nombre (choix au moment de l'édition, design inchangé) |
| `_organisation.blade.php:198` | sous-titre reconnaissance conservé (générique, non factuel) — inscrit en liste blanche dans PATTERNS |
| `actualites-index`, `documents-index`, `domaines-index`, `partenaires` | mêmes `?:` alignés sur la règle |

Tests : `assertDontSee` des phrases supprimées sur la base **minimale** (migration seule) — c'est le filet qui empêche le retour des replis.

## Lot 4 — Documentation & cohérence

`PATTERNS §20` réécrit : tableau squelette/contenu, « `firstOrCreate` = write-once ⇒ jamais de fait client en code », `pages.json`, chemin prod `migrate` → `import`. ➕ `§21` import client (contrat JSON, manifeste, interdits). Runbook : `migrate --force` → `oaat:pages provision` → `oaat:import-client --dry-run` → `oaat:import-client` (jamais `--seed`). `Page::SYSTEM_SLUGS` dérivé de `SystemPages::slugs()` (supprime la 2ᵉ liste). `oaat:pages check` : signale en plus les pages dont les sections éditoriales sont vides (audit non bloquant, exit 0).

## Lot 5 — Validation

```
php artisan test --filter='SystemPageProvisionTest|OrganisationPageTest|PageContentImportTest'
php artisan test                 # référence : 179 tests, 4 échecs pré-existants
vendor/bin/pint --dirty
php artisan migrate:fresh --seed  # local : rendu complet via import
php artisan oaat:export-client --path=/tmp/client && php artisan oaat:import-client --dry-run --path=/tmp/client
```

## Matrice de tests

| Test | Assertion clé |
|---|---|
| `SystemPageProvisionTest` (9) | 7 pages après migration seule ; 200 FR/EN ; **aucun fait client** ; whitelist de clés ; contrat organisation = projets |
| `OrganisationPageTest` (10) | rendu + gating `$has` + fondateur + identité + SEO — sur **fixture**, plus sur le bootstrap |
| `PageContentImportTest` (7) | remplit les champs vides ; **ne touche pas** un champ édité (`updated_at` figé) ; idempotent ; remplit EN seul si FR saisi ; slug inconnu → exception + rollback ; `--dry-run` → 0 écriture ; `migrate`+`import` → page complète |
| `ClientContentRoundTripTest` (2) | export → base purgée → import → compteurs et contenu témoin identiques ; JSON sans `id`/`*_at` |

## Risques et parades

| Risque | Parade |
|---|---|
| Prod migrée sans import : page coquille (titre + carte d'identité + compteurs) | Assumé et documenté ; runbook impose l'import ; `oaat:pages check` signale les sections vides |
| Import rejoué écrase une correction client | Remplissage seul-si-vide **par champ et par locale** + test `updated_at` figé ; `--force` ne concerne que le manifeste |
| Perte du contenu de référence | `pages.json` commité, généré par exporteur, aller-retour testé (diff relisible en revue) |
| Cascade de tests | Fixtures locales, jamais le JSON réel |
| Repeaters Filament | Inchangés — zéro régression admin |

**Hors périmètre assumé** : pas de nouvelles colonnes, pas de modèles `Milestone/Recognition/Zone` (dette documentée, déclencheur : >30 zones ou filtrage public par province), pas de `DROP COLUMN`, pas de migration destructive, pas de `--seed` en prod.

---

Le plan est aligné sur ta décision A, sans zone grise restante. **Bascule en Act mode** et j'exécute dans cet ordre : Lot 1 → point de contrôle → Lot 2 → Lot 3 → Lot 4 → Lot 5, avec un run de tests à chaque palier.