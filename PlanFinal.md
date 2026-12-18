## Dernière analyse avant production — ce qui reste, pourquoi, et le plan

J'ai relu `AuditMisProd.md`, re-vérifié les affirmations sur le dépôt et la base, et **trois constats nouveaux invalident partiellement l'audit actuel**. Voici la photographie exacte.

---

### 1. Verdict en une phrase

Le socle est bon : les 3 bloquants d'origine sont bien levés, l'import 7 sections fonctionne, 219/223 tests passent. **Mais il reste 2 bloquants invisibles dans l'audit actuel, 2 vrais défauts publics/administration prouvés, et le lot « documents du client » n'existe pas encore.** Rien de tout cela n'est cosmétique.

---

### 2. Ce que j'ai trouvé de neuf (et qui change l'audit)

**F1 — Deux migrations obsolètes sont supprimées dans l'arbre de travail mais pas dans Git** (`git status` → `D`)
`database/migrations/2026_12_04_000000_create_partenaires_page.php`
`database/migrations/2026_12_05_152411_create_actualites_page.php`
Elles faisaient un `updateOrInsert` de **corps rédigés par nous** (« L'OAAT conduit ses projets avec des agences des Nations Unies… »). Un clone neuf (donc la prod) les rejouerait : les pages `partenaires`/`actualites` seraient **pré-remplies**, `SystemPageProvisioner::provision()` les **conserve** (`firstOrCreate`), et l'import « remplissage seul-si-vide » **ignorerait le contenu du client pour ces deux pages**. C'est le risque le plus grave restant, et il est invisible aujourd'hui. → **`git rm` + commit obligatoire avant tout déploiement.**

**F2 — La recherche `LIKE` sur JSON est sensible à la casse** (cause réelle de 3 des 4 échecs « préexistants »)
Preuve SQL sur la base `oaat` (colonnes en `utf8mb4_unicode_ci`) :
```
json_unquote(json_extract(title,'$.fr')) LIKE '%Nyamu%'        → 1
json_unquote(json_extract(title,'$.fr')) LIKE '%nyamubanda%'  → 0
... COLLATE utf8mb4_unicode_ci LIKE '%nyamubanda%'            → 1
```
`JSON_UNQUOTE()` renvoie une valeur en collation `utf8mb4_bin` : `LIKE` devient binaire. Conséquences en production :
- `/fr/projets?q=…` ne trouve rien si la casse ne correspond pas (`ProjetIndexTest::test_index_recherche_plein_texte`) ;
- **les 13 colonnes `searchable` de Filament** (`DocumentsTable`, `ProjectsTable`, `PartnersTable`, `PagesTable`, `DomainsTable`, `ActualitiesTable`, `TeamMembersTable`, `AlbumsTable`, relations managers) sont dans le même cas : le client qui cherche « catalogue » ne trouve pas « Catalogue… » (`DocumentResourceTest`).

**F3 — Le repli français du corps domaine a été désactivé**
`app/Models/Domain.php:43` :
```php
return (string) ($this->getTranslation('body', $locale) ?: "");  //$this->getTranslation('body', 'fr'));
```
Sur `/en/domaines/…`, un domaine dont seul `body.fr` est rempli **perd sa section « Notre action »** (`DomaineShowTest::test_le_corps_notre_action_utilise_le_repli_francais`). C'est une violation directe de PATTERNS §5.

**F4 — Les « documents du client » sont identifiés**
`/home/ethan/Téléchargements/Pages du site de l'oaat fait avec/` : **11 PDF** (~1 Mo au total, dont `presentation-oaat-et-ses-experiences.pdf` 976 Ko) + `files.zip` (mêmes fichiers + les 10 maquettes HTML, **aucune image**). Les titres définitifs sont dans `documents.html`. Le client n'a donc pas livré de photos : le périmètre « import par lot » = **documents**, pas albums.

**F5 — Ce qui est déjà fait, contrairement à ce que dit l'audit**
- `database/data/client/*.json` et `tests/Fixtures/client/*.json` **sont versionnés** (`git ls-files` les liste) → l'action « `git add` » est caduque.
- La migration `…_table.php.php` **n'existe plus** (`find` vide) → l'action « renommer » est caduque.
- `filament:assets` : `composer.json` exécute `filament:upgrade` en `post-autoload-dump`, qui publie `public/css|js|fonts/filament` (gitignorés). **Pas un bloquant**, sauf déploiement `composer install --no-scripts` — à mentionner dans le runbook, pas à corriger.
- `SettingResourceTest` : seule différence = **ordre des clés** (`url` avant `platform`). Aucun impact prod → correction du test, pas du code.

**F6 — `pages.json` n'est pas du contenu client validé**
C'est un export de la base de dev, donc il contient **nos** textes (dont les corps `partenaires`/`actualites` issus de F1, `organisation.body` 997 car.). Il doit être présenté comme « référence à valider », sinon le site publiera nos phrases comme si le client les avait écrites.

---

### 3. Ce qui reste vraiment, classé par criticité

| # | Reste à faire | Pourquoi avant la prod |
|---|---|---|
| **1** | **Committer la suppression des 2 migrations** (`git rm`) | Sinon un clone neuf réinjecte nos textes, les pages sont considérées « remplies » et l'import saute le contenu client (F1) |
| **2** | **Lot `documents` : import par lot + les 11 PDF** | Demande explicite : zéro téléversement manuel. Aujourd'hui rien n'existe pour les binaires (F4) |
| **3** | **Recherche JSON insensible à la casse** (helper + 14 points d'appel) | Recherche publique `/projets` et recherche admin cassées sur une casse différente (F2) |
| **4** | **Repli FR `Domain::bodyHtml()`** | Section « Notre action » absente des fiches domaine EN (F3) |
| **5** | `composer install --no-dev -o` sur clone/CI | Dernier bloquant A1 non prouvé (Packagist timeout) — à rejouer, sinon installation prod non garantie |
| **6** | Décision **B3 Tailwind CDN** | `cdn.tailwindcss.com` est un compilateur runtime : si le CDN est bloqué/lent (contexte RDC), le site s'affiche sans style. À assumer noir sur blanc ou à builder localement |
| **7** | Décision **B6 sauvegardes** | `spatie/laravel-backup` installé, aucun `config/backup.php`. La base est la seule source de vérité éditoriale : sans sauvegarde planifiée, perte = perte |
| **8** | **Validation client de `pages.json`** | Publier nos textes à la place des siens est un risque éditorial, pas technique (F6) |
| **9** | Dettes éditoriales `_about` + phrase du footer | Toujours dans les vues ; ce sont des faits client |
| **10** | Fix `SettingResourceTest` (clé/ordre) | Garder une suite verte = signal fiable au déploiement |
| **11** | Décisions mineures : `FilamentInfoWidget`, D12 (`mailto:`) | Confort / cohérence, non bloquant |

B3 et B6 sont les deux seules **vraies décisions produit** encore ouvertes. Tout le reste est mécanique.

---

### 4. Plan d'exécution (ordre strict, chirurgical)

**Étape 0 — Vérité du dépôt**
1. `git rm database/migrations/2026_12_04_000000_create_partenaires_page.php database/migrations/2026_12_05_152411_create_actualites_page.php` + commit.
2. Vérifier `git status` propre (hors fichiers de travail).

**Étape 1 — Défauts prouvés**
3. `app/Support/Search/JsonSearch.php` (nouveau) : `whereLike(Builder, string $column, ?string $locale, string $search)` → MySQL `json_unquote(json_extract(\`col\`, '$."fr"')) COLLATE utf8mb4_unicode_ci LIKE ?`, repli SQLite `LOWER(json_extract(...))`. Test unitaire dédié.
4. Remplacer les **13 closures `searchable`** Filament + le bloc `ProjetController` lignes 84-95.
5. `Domain::bodyHtml()` : repli FR restauré (`$locale` vide → `fr`), test existant repasse.
6. `SettingResourceTest` : comparaison insensible à l'ordre des clés (tri des clés du social).
   → Objectif : **223/223 verts**, 0 échec résiduel.

**Étape 2 — Lot documents (nouveau)**
7. Copier les 11 PDF dans `database/data/client/documents/` (≈1 Mo, versionnés ; rien dans `.gitignore` ne les exclut).
8. `database/data/client/documents.json` : 11 enregistrements `{file, title{fr,en?}, type?, theme?, published_at?}` — titres repris de `documents.html`, `published_at` à trancher (date de livraison maquette ou brouillon).
9. `ClientContentImporter` : section `documents` :
   - identité = `title.fr` (doublon dans le lot ⇒ erreur) ;
   - validation **avant écriture** : fichier présent sous `<path>/documents/`, extension `pdf|doc|docx|xls|xlsx`, ≤ 20 Mo, chemin sans `..` ;
   - création si absente (titre FR obligatoire), sinon `fill()` seul-si-vide (`title.en`, `type`, `theme`, `published_at`) ;
   - média : `addMedia(...)->toMediaCollection('file')` **uniquement si `! hasMedia('file')`**, jamais de remplacement ;
   - `--dry-run` : aucune création, **aucun fichier écrit** ;
   - exception en phase B : nettoyage des répertoires média créés depuis `max(media.id)` initial.
10. `ImportManifest::fingerprint()` : inclure les binaires (nom + taille + mtime) ; `missingTargets()` : `documents` si un `title.fr` livré est absent.
11. `oaat:export-client` : section `documents` (+ `--with-files` pour recopier les binaires) ; `SECTIONS` à 8.
12. Tests : `ImportDocumentsTest` (création+média, idempotence, non-remplacement, fichier invalide ⇒ zéro écriture, dry-run sans fichier, doublon, extension interdite) + fixture PDF ; étendre `ClientContentRoundTripTest` (export → purge → import documents à l'identique) et `ImportClientContentTest`.
13. Docs : PATTERNS §21 (contrat + « albums » seul hors périmètre), `Implémentation_Importseeder.md` §8, runbook.

**Étape 3 — Décisions et clôture**
14. B3 : soit CDN assumé (documenté + surveillance), soit `npm run build` + `@vite` (impact : layout + `composer` script `npm run build`).
15. B6 : `config/backup.php` planifié (DB + `storage/app/public`) **ou** cron `mysqldump` documenté.
16. `_about` + phrase footer → `pages.json` (`accueil`).
17. `composer install --no-dev -o` sur clone ; si réseau bloqué → CI.
18. `oaat:import-client --dry-run` puis réel sur une base vierge ; `oaat:pages check` exit 0.

---

### 5. Contrat `documents.json` (proposition exacte)

```json
[
  { "_readme": "Documents livrés par le client. `file` est relatif à database/data/client/documents/." },
  { "file": "presentation-oaat-et-ses-experiences.pdf",
    "title": { "fr": "Présentation de l’OAAT et ses expériences avec les partenaires" },
    "type": "rapport", "theme": "inst", "published_at": "2026-12-01 00:00:00" },
  { "file": "fiche-identite-oaat.pdf", "title": { "fr": "Fiche d’identité de l’OAAT" }, "type": "autre", "theme": "inst" },
  { "file": "reconnaissance-officielle-oaat.pdf", "title": { "fr": "Reconnaissance officielle de l’OAAT" }, "type": "attestation", "theme": "conf" },
  { "file": "portefeuille-projets-realises-1994-2024.pdf", "title": { "fr": "Portefeuille des projets réalisés, 1994–2024" }, "type": "etude", "theme": "inst" },
  { "file": "projets-disponibles-en-attente-de-financement.pdf", "title": { "fr": "Projets disponibles en attente de financement" }, "type": "etude", "theme": "inst" },
  { "file": "fiche-projet-amenagement-huit-territoires.pdf", "title": { "fr": "Fiche de projet : Aménagement des huit territoires" }, "type": "etude" },
  { "file": "fiche-projet-drainage-marais-nyamubanda.pdf", "title": { "fr": "Fiche de projet : Drainage du marais de Nyamubanda, Walungu" }, "type": "etude" },
  { "file": "fiche-projet-relance-agricole-fizi.pdf", "title": { "fr": "Fiche de projet : Relance de la production agricole à Fizi" }, "type": "etude" },
  { "file": "fiche-projet-riz-fizi.pdf", "title": { "fr": "Fiche de projet : Relance de la production de riz à Fizi" }, "type": "etude" },
  { "file": "fiche-projet-genre-sud-kivu.pdf", "title": { "fr": "Fiche de projet : Intégration du genre dans le Sud-Kivu" }, "type": "etude", "theme": "droits" },
  { "file": "fiche-projet-prevention-ebola-covid-mpox-ecoles.pdf", "title": { "fr": "Fiche de projet : Prévention d’Ebola, COVID-19 et mpox en milieu scolaire" }, "type": "etude" }
]
```
Notes : `type`/`theme` sont facultatifs (nullable, « Non classé » dans l'admin) ; un enregistrement sans `published_at` reste un **brouillon** invisible publiquement — c'est le seul point éditorial à trancher (date de livraison maquette ou saisie client).

---

### 6. `AuditMisProd.md` — réécriture complète (à exécuter en Act)

La nouvelle version remplacera intégralement l'actuelle, avec cette structure :

1. **Verdict + base de tests** (219/223 → cible 223/223 ; 4 échecs expliqués, dont 2 vrais défauts et 1 fragilité de test).
2. **Bloquants** : A1 `composer --no-dev` (à prouver), A2 admin (levé), A3 base vide (levé), **A4 migrations obsolètes non supprimées dans Git (ouvert)**, **A5 import documents (ouvert)**.
3. **Défauts corrigés dans ce lot** : recherche JSON (14 points), repli `bodyHtml`, test Setting.
4. **Nouveau lot documents** : contrat, garanties, fichiers, tests, runbook.
5. **Décisions produit** : B3 Tailwind CDN, B6 sauvegardes, FilamentInfoWidget, D12.
6. **Hygiène** : `.php.php` et `git add` **clos** ; note `filament:assets` ; note `pages.json` = référence à valider.
7. **Dettes éditoriales** (`_about`, footer).
8. **Runbook définitif** (ordre corrigé : `.env` → `key:generate` → `composer install` → `migrate --force` → `oaat:pages provision` → `storage:link` → `oaat:admin` → `oaat:import-client --dry-run` → réel → `optimize` + `filament:assets` si `--no-scripts` → permissions → vérifs HTTP).
9. **Checklist Go/No-Go** et **ordre des actions restantes**.

---

### 7. Ce qu'il me faut de toi

Deux points seulement :

1. **`published_at` des 11 PDF** : date de livraison maquette (`2026-12-01`) pour qu'ils soient publics immédiatement, ou brouillons à dater par le client ?
2. **B3 Tailwind** : CDN assumé (documenté) ou build local ?

Ensuite, **bascule en Act mode** : j'applique le plan dans l'ordre (suppression migrations commitée, recherche insensible à la casse, repli FR, lot documents complet avec ses tests, puis réécriture intégrale de `AuditMisProd.md` et mise à jour de `PATTERNS.md` §21 / `Implémentation_Importseeder.md` §8).