# Audit de mise en production — état après le lot « documents » et Tailwind local

**Verdict : aucun bloquant de démarrage ne subsiste dans le code.** Le site
s'ouvre avec son contenu réel par `migrate` + `oaat:import-client` (8 sections,
documents compris), sans seeder, avec un CSS construit localement.

Référence de tests : **232 tests, 232 verts, 1 590 assertions** (258 s).
Les 4 échecs dits « pré-existants » ont été expliqués puis corrigés : ce
n'étaient ni des hasards ni des tests fragiles, mais **deux vrais défauts**
(recherche `LIKE` sensible à la casse sur JSON, repli français du corps domaine
désactivé) et **une fragilité de test** (ordre des clés d'un objet JSON).

---

## A. Bloquants

| # | Bloquant | État |
|---|---|---|
| A1 | `composer install --no-dev` détruisait le site (Filament en `require-dev`) | ✅ corrigé (`require` + lock propre) — **preuve sur clone à rejouer** |
| A2 | `/admin` sans contrôle d'accès | ✅ `FilamentUser` + `canAccessPanel()` + `oaat:admin` |
| A3 | Base vierge vide hors pages | ✅ import 7 sections métier |
| A4 | Deux migrations obsolètes (contenu rédigé par nous) supprimées du disque mais **pas de Git** | ✅ supprimées, **commit `7c74d1d`** |
| A5 | Documents du client non importables (binaires) | ✅ 8e section `documents` + 15 PDF livrés |
| A6 | Tailwind chargé par CDN en production | ✅ build Vite local, `@theme` dans `resources/css/app.css` |

### A1 — `composer install --no-dev` (à re-prouver sur clone)

`filament/filament` est en `require` ; `composer.lock` porte les 11 paquets
Filament dans `packages`, **aucun** dans `packages-dev`. `php -r "require
'vendor/autoload.php'; var_dump(class_exists('Filament\Panel'));"` → `true`.
La tentative sur clone a échoué sur un timeout Packagist (`curl error 28`) ;
**à rejouer en CI avant le premier déploiement** : seule case non cochée qui
dépende du réseau.

Note vérifiée : `composer.json` exécute `filament:upgrade` en
`post-autoload-dump`, qui publie lui-même `public/css|js|fonts/filament`
(gitignorés). **Aucune commande `filament:assets` n'est nécessaire**, sauf
déploiement avec `composer install --no-scripts`.

### A4 — pourquoi c'était le risque le plus grave

`2026_12_04_000000_create_partenaires_page.php` et
`2026_12_05_152411_create_actualites_page.php` écrivaient des corps rédigés par
nous. Sur un clone neuf (donc en production), elles pré-remplissaient les pages
`partenaires`/`actualites` ; `SystemPageProvisioner` les conservait
(`firstOrCreate`) et l'import « remplissage seul-si-vide » **ignorait alors le
contenu du client pour ces deux pages**. Les fichiers sont supprimés du dépôt :
un `git pull` en production ne les rejouera plus.

### A5 — lot documents (binaires)

15 fichiers réels livrés dans `database/data/client/documents/` (6,4 Mo),
**versionnés** : le déploiement n'a aucun téléversement manuel à faire.

- Publiés (`published_at` = date de livraison de la maquette, 2026-12-01) :
  3 instruments africains (droits humains), autorisation du Gouverneur,
  certificat de dépôt, certificat du ministère du Plan, RCCM.
- **Brouillons** (sans `published_at`, donc invisibles publiquement) : extrait
  du registre de commerce, affiliation INSS, document INPP, identification
  nationale, numéro d'impôt (DGI), rapport d'audit, document DIVAH, **document
  bancaire (compte)**. Ces pièces sont dans l'admin, prêtes à être datées par
  le client s'il juge leur publication utile — publier un compte bancaire ou un
  rapport d'audit sans son accord serait une fuite, pas une livraison.
- Écartés volontairement : le dépliant `.rtf` (RTF absent des
  `acceptedFileTypes` de `DocumentForm`), la photo `11.1DOCUMENT F92 (2).jpg`
  (format image) et les doublons `… (2).pdf` (octets identiques).

### A6 — Tailwind local (plus aucun CDN)

- `resources/css/app.css` : palette, polices et animations déclarées en
  `@theme`, reprises à l'identique de l'ancien `tailwind.config` inline.
- `layouts/app.blade.php` : le `<script src="https://cdn.tailwindcss.com">` et
  son bloc de configuration ont disparu, remplacés par
  `@vite('resources/css/app.css')` **gardé** par l'existence de
  `public/build/manifest.json` (sinon `@vite` lève sur un poste sans build).
- `public/build` est gitignoré : **`npm ci && npm run build` devient une étape
  obligatoire du déploiement** (sinon le site sort sans style).
- Build vérifié : `public/build/assets/app-BMEEB2v_.css`, 115,9 Ko, jetons
  présents (`#12263f` ×28, `#e3a82b` ×2).
- Reste externe : Google Fonts (`fonts.googleapis.com`), non bloquant.

---

## B. Défauts prouvés et corrigés dans ce lot

### B1 — Recherche `LIKE` sur colonne JSON : collation binaire

Preuve SQL sur la base de développement :

```
json_unquote(json_extract(title,'$.fr')) LIKE '%Nyamu%'        → 1
json_unquote(json_extract(title,'$.fr')) LIKE '%nyamubanda%'  → 0
... COLLATE utf8mb4_unicode_ci LIKE '%nyamubanda%'            → 1
```

`JSON_UNQUOTE()` renvoie du `utf8mb4_bin` : le `LIKE` devient sensible à la
casse. Touchait la recherche publique `/projets` et **14 colonnes `searchable`
de Filament** (documents, projets, albums, domaines, pages, actualités,
partenaires, membres, relations managers).

Correctif : `App\Support\Search\JsonSearch` (MySQL `utf8mb4_unicode_ci`,
SQLite `lower()`), branché sur les 14 closures et sur `ProjetController`.
Documenté en `PATTERNS §22` — ne jamais réintroduire `->searchable()` nu sur une
colonne JSON.

### B2 — Repli français du corps domaine désactivé

`Domain::bodyHtml()` contenait `?: "");  //$this->getTranslation('body', 'fr'));`.
Sur `/en/domaines/…`, un domaine rédigé uniquement en français perdait sa
section « Notre action ». Repli restauré (PATTERNS §5).

### B3 — Fragilité du test Setting (pas un défaut applicatif)

Le test comparait l'objet `socials` clé à clé dans un ordre fixe ; Filament ne
garantit pas cet ordre. Il compare désormais chaque clé. **Aucun changement de
comportement du site.**

## C. Contrat d'import — la 8e section `documents`

```json
[
  { "_readme": "…" },
  { "file": "charte-africaine-droits-hommes-et-peuples.pdf",
    "title": { "fr": "Charte africaine des droits de l'homme et des peuples" },
    "type": "politique", "theme": "droits",
    "published_at": "2026-12-01 00:00:00" },
  { "title": { "fr": "Document de catalogue sans fichier" }, "type": "autre" }
]
```

- Identité = `title.fr` (un titre livré deux fois ⇒ erreur, avant écriture).
- `file` est un **nom simple** relatif à `…/documents/` : ni chemin, ni `..`,
  extension dans `pdf|doc|docx|xls|xlsx`, 20 Mo maximum (miroir de
  `DocumentForm`). `file` absent = document de catalogue sans pièce jointe.
- `published_at` absent = brouillon invisible publiquement ; `type` et `theme`
  sont validés contre `DocumentType` / `DocumentTheme`.
- Le binaire est attaché **une seule fois** : à la création, ou si le document
  n'a pas encore de média. Une version téléversée dans Filament n'est jamais
  remplacée. `--dry-run` n'écrit ni ligne ni fichier ; une erreur en phase B
  supprime les médias créés (aucun fichier orphelin).
- Manifeste : empreinte des `*.json` **et** des binaires (nom + taille) ;
  `missingTargets()` vérifie aussi que chaque `title.fr` livré existe en base.
- Export : `oaat:export-client {--with-files}` recopie les binaires dans
  `documents/` — le lot exporté est réimportable tel quel (test dédié).
- Couverture : `ImportDocumentsTest`, **9 cas** (création + média, brouillon
  sans fichier, non-remplacement, simulation, fichier absent, extension
  refusée, chemin relatif, titre dupliqué, `title.fr` manquant, aller-retour
  export `--with-files` → purge → import).

Vérifications réelles effectuées :

- `oaat:import-client --dry-run` → **15 documents validés**, 0 écriture,
  les 7 sections métier « 0 remplie / tout conservé » (contrat non destructif).
- `oaat:import-client` → 15 documents créés, **7 publiés**, 15 médias ;
  `Document::count()` = 18 (15 livrés + 3 brouillons de référence du seeder).

---

## D. Décisions produit encore ouvertes

| # | Décision | Pourquoi elle vous revient |
|---|---|---|
| D1 | Sauvegardes : `config/backup.php` planifié **ou** `mysqldump` documenté | la base est la seule source de vérité éditoriale ; `spatie/laravel-backup` est installé mais sans configuration |
| D2 | Publication des 8 brouillons `documents` | pièces juridiques/financières : c'est au client de dater ce qu'il veut exposer |
| D3 | `pages.json` = **référence à valider** | c'est un export de la base de développement (donc nos textes) ; l'import ne remplit que des vides, une correction dans Filament est toujours prioritaire |
| D4 | `FilamentInfoWidget` sur le tableau de bord | affiche la version de Filament : confort, pas sécurité |
| D5 | D12 : liens de partage `mailto:` hérités de la maquette | choix d'expérience, aucun impact serveur |
| D6 | Google Fonts en externe | dépendance réseau (latence RDC) ; auto-héberger les deux familles est possible |

---

## E. Hygiène — points clos et pièges

- ✅ `database/data/client/*.json`, `database/data/client/documents/` et
  `tests/Fixtures/client*` sont **versionnés** (`git ls-files` les liste).
- ✅ La migration à double extension (`.php.php`) **n'existe plus** : rien à
  renommer.
- ✅ `database/seeders/PartnerSeeder.php.bak` supprimé.
- ✅ Les 2 migrations de contenu obsolètes sont supprimées **dans Git**
  (commit `7c74d1d`).
- ⚠️ `public/build/` est gitignoré : le build CSS **doit** tourner sur le
  serveur (`npm ci && npm run build`). Le layout tolère l'absence de manifest
  (pas d'exception), mais le site serait alors sans style.
- ⚠️ Poids du dépôt : +6,4 Mo de PDF. C'est le prix d'un déploiement sans
  téléversement manuel ; à déplacer vers un stockage externe seulement si le
  dépôt doit rester léger.
- ℹ️ `Implémentation_Importseeder.md` conservé (D8 non appliquée) :
  `PATTERNS.md` §21 est la source canonique du contrat.

## F. Dettes éditoriales assumées

Deux textes institutionnels restent dans des vues — ils **s'affichent
toujours** (ce ne sont plus des replis conditionnels), mais ce sont des faits
client :

1. `partials/_about.blade.php` : titre + paragraphe « Mission / Organisation »
   de l'accueil.
2. `partials/_footer.blade.php` : phrase de présentation « Aménagement des
   territoires et développement durable… depuis 1995 ».

À porter vers `pages.json` (page `accueil`) lors du lot « contenu d'accueil ».

---

## G. Runbook de production (définitif, ordre corrigé)

| # | Commande | Attendu |
|---|---|---|
| 0 | `mysqldump … > sauvegarde.sql` + `tar czf storage-public.tgz storage/app/public` | sauvegarde (si D1 reste « mysqldump ») |
| 1 | `cp .env.production.example .env` puis renseigner | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, MySQL, SMTP |
| 2 | `php artisan key:generate` | clé propre au serveur |
| 3 | `composer install --no-dev -o` | publie aussi les assets Filament (`filament:upgrade`) |
| 4 | `npm ci && npm run build` | **obligatoire** : `public/build/` est gitignoré ; sans lui, aucun style |
| 5 | `php artisan migrate --force` | 7 pages système + colonnes `vision`/`mission` |
| 6 | `php artisan storage:link` | tous les modèles forcent le disk `public` |
| 7 | `php artisan oaat:pages provision` puis `oaat:pages check` | idempotent, exit 0 |
| 8 | `php artisan oaat:admin contact@oaat.cd --name="…"` | compte réel + rôle (jamais `admin@oaat.test`) |
| 9 | `php artisan oaat:import-client --dry-run` | relire : 7 sections métier à remplir, **15 documents** validés, 0 écriture |
| 10 | `php artisan oaat:import-client` | contenu réel + 15 PDF attachés + manifeste |
| 11 | `php artisan optimize` + `php artisan permission:cache-reset` | config/route/view + cache Spatie |
| 12 | `chown -R www-data storage bootstrap/cache public/build` | permissions |
| 13 | `GET /fr/ /fr/organisation /fr/domaines /fr/domaines/<slug> /fr/projets /fr/actualites /fr/documents /fr/contact` + `/admin` | 200, contenus réels, PDF téléchargeables, changement de mot de passe via Profile |
| ✗ | `migrate --seed`, `db:seed`, `migrate:fresh`, `db:wipe` | **interdits** (garde en place, mais la règle reste) |

Si le serveur n'a pas Node : construire `public/build/` hors production et le
déposer sur le serveur (ou cesser d'ignorer ce répertoire dans Git) — c'est une
décision d'exploitation, pas de code.

---

## H. Checklist Go/No-Go

```
[x] filament/filament en require (lock : packages, packages-dev vide)
[x] php -r "class_exists(Filament\Panel)" → true
[ ] composer install --no-dev -o sur clone         → à rejouer (réseau/CI)
[x] npm run build → CSS 115,9 Ko avec les jetons du thème (plus de CDN)
[x] migrate --force                                → 7 pages (test dédié)
[x] oaat:pages provision && oaat:pages check       → exit 0
[x] oaat:admin                                     → compte + rôle (tests)
[x] import 8 sections (documents inclus)           → dry-run puis réel vérifiés
[x] recherche JSON insensible à la casse           → JsonSearch + tests Filament
[x] repli FR du corps domaine                      → DomaineShowTest vert
[x] migrations de contenu supprimées DANS GIT      → commit 7c74d1d
[x] data client + fixtures + PDF versionnés        → git ls-files
[x] suite complète verte                           → 232/232, 1 590 assertions
[ ] sauvegardes (config/backup.php ou mysqldump)   → décision D1
[ ] pages.json validé par le client                → décision D3
[ ] publication des 8 brouillons documents         → décision D2
[ ] dettes éditoriales _about + phrase du footer   → lot « accueil »
```

---

## I. Ce qui reste, par ordre

1. **Prouver** `composer install --no-dev -o` sur un clone ou en CI (réseau).
2. **Trancher** les sauvegardes (D1) : sans sauvegarde planifiée, une perte de
   base est définitive.
3. **Faire valider** `pages.json` par le client, et **dater** les 8 brouillons
   de documents (D2/D3).
4. **Porter** les deux dettes éditoriales dans `pages.json` (lot « accueil »).
5. Décisions mineures : `FilamentInfoWidget` (D4), `mailto:` de partage (D5),
   auto-hébergement des polices (D6).


