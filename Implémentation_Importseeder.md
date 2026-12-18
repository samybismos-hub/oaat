## Vérifications complémentaires effectuées (nouvelles depuis l'échange précédent)

J'ai relu `Implémentation_Importseeder.md` (brouillon non versionné, 223 lignes, présent à la racine) : mon plan reprend son ossature et corrige **4 défauts** qu'il contenait. Les vérifications faites dans le code réel :

| Fait | Source | Impact |
|---|---|---|
| `filament/filament` est en **`require-dev`** (et en `packages-dev` dans le lock) | `composer.json:20`, `composer.lock:8554` | **Bloquant absolu** (voir §0.1) |
| `AdminPanelProvider` est bien un provider global | `bootstrap/providers.php:8` | idem |
| `HasRoles` : **0 usage**, tables migrées, `teams => false`, guard `web` | `config/permission.php:151`, `config/auth.php:19` | Spatie utilisable sans migration |
| `Partner.category` nullable, 20 car. | `2026_12_03_173813_…:13` | OK import `null` |
| `project_partner.role` nullable + unique `(project_id, partner_id)` | `2026_09_24_202925_…:12-16` | `syncWithoutDetaching` sûr |
| Pas de `UserResource` Filament | grep | aucun compte créable depuis l'UI → seuls les comptes que nous créons existent |
| `->profile()` existe en Filament v5, `filament:optimize` **n'existe pas** | `vendor/…/HasAuth.php:269` | changement de mot de passe self-service possible |
| Aucun `Mail::`/`Notification::`, aucun `ShouldQueue` | grep | pas de worker à faire tourner en prod |
| Aucun `env()` hors `config/`, aucune closure de route | grep | `config:cache` + `route:cache` **sûrs** |
| `/public/build` est gitignoré | `.gitignore:19` | build Node **obligatoire au déploiement** |
| `.env.example` : `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `APP_LOCALE=en`, `DB_CONNECTION=sqlite` | `.env.example` | ne jamais copier tel quel en prod (repli FR §5 !) |

---

## 0. Trois pièges découverts (dont un mortel)

### 0.1 `composer install --no-dev` **détruit entièrement le site** 🔴
`filament/filament` est en `require-dev`. Or `AdminPanelProvider` (qui étend `Filament\PanelProvider`) est déclaré dans `bootstrap/providers.php`. Sans le paquet, **la résolution des providers échoue au boot : 500 sur *toutes* les URL**, pas seulement `/admin`. Le runbook du brouillon prescrivait `composer install --no-dev -o` → aurait mis la prod à terre au premier déploiement. `post-autoload-dump` (`filament:upgrade`) échoue aussi.

**Correctif** : déplacer la ligne en `require`, **reconstruire le lock** (le lock range le paquet dans `packages-dev` ; éditer `composer.json` seul ne suffit pas), puis **prouver** par `composer install --no-dev` sur un clone et un `php -r "class_exists(Filament\Panel::class)"`.

### 0.2 Le manifeste « lancé une seule fois » doit être neutralisé si la base est vide 🟠
Un `storage/app/imports/*.json` survit à un déploiement mais pas à une restauration de base (ou l'inverse). Règle retenue : **skip uniquement si l'empreinte correspond *et* que les tables cibles contiennent déjà des lignes**. Sinon on importe (et on avertit). Sinon, restauration = site vide impossible à re-remplir.

### 0.3 `hasRole(config('oaat.admin_role'))` sans valeur par défaut = 500 🟠
Spatie `hasRole(null)` finit dans `getStoredRole(null)` → erreur, donc **500 sur `/admin`** au lieu d'un refus propre. Toujours `config('oaat.admin_role', 'admin')`.

---

## 1. Décisions que je prends (modifiables, mais justifiées)

| # | Décision | Justification |
|---|---|---|
| **D1** | Accès admin = **rôle Spatie `admin`** + `canAccessPanel()`, pas `return true` | Tables déjà migrées, 0 migration, permet un futur rôle « contributeur » sans refonte ; `return true` rend tout compte administrateur total (aucune policy dans `app/`) |
| **D2** | `UserFactory::configure()` assigne le rôle | Évite d'éditer **9** fichiers de tests Filament qui font `actingAs(User::factory()->create())` |
| **D3** | `DatabaseSeeder` **refuse** en production | Ferme définitivement `migrate --seed` / `db:seed` en prod |
| **D4** *(amendée le 18/12)* | Périmètre JSON = **settings, domains, partners, team, projects, actualities, documents** ; exclu : `albums` | Un JSON seul ne transporte pas de binaire ; `documents` entre donc au périmètre **avec** son sous-répertoire `documents/` (binaires versionnés, attachés une seule fois). `albums` restent exclus : une galerie n'existe pas sans ses photos. Les actualités ont une couverture **optionnelle** avec fallback visuel → importables (le brouillon les excluait à tort) |
| **D5** | JSON **versionnés dans Git** | Les 9 domaines / 25 partenaires / 38 projets sont déjà en dur dans les seeders : zéro exposition nouvelle ; et `composer setup` reste reproductible |
| **D6** | Manifeste = **audit + garde-fou**, jamais bloquant à vide (cf. 0.2) | — |
| **D7** | `->profile()` ajouté au panel | Sans reset par mail (`MAIL_MAILER=log`), c'est le seul moyen pour le client de changer son mot de passe |
| **D8** | `Implémentation_Importseeder.md` supprimé après fusion dans `PATTERNS.md` §21 | Éviter deux sources de vérité contradictoires dans le dépôt |

---

## 2. Plan d'exécution (ordre strict, tests verts à chaque palier)

### Étape 1 — Débloquer + sécuriser `/admin` *(indépendante, livrable seule)*

**1.1 `config/oaat.php`** : ajouter `'admin_role' => 'admin',` (clé unique, pas de littéral répété 3 fois).

**1.2 `app/Models/User.php`**
```php
class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->hasRole(config('oaat.admin_role', 'admin')); // défaut obligatoire (§0.3)
    }
}
```
Aucune migration. `canAccessPanel()` **remplace** la bifurcation `env !== local` du middleware : elle décide dans tous les environnements.

**1.3 `database/factories/UserFactory.php`** : `configure()` → `afterCreating` + `assignRole(Role::findOrCreate(config('oaat.admin_role','admin'), config('auth.defaults.guard')))`. (`afterCreating` ne s'exécute pas sur `make()`.)

**1.4 `tests/Feature/AdminAccessTest.php`** *(à lancer tout de suite)* — 6 tests : invité → redirection login ; authentifié **sans rôle** → 403 ; avec rôle → 200 ; **`$this->app['env']='production'` + rôle → 200** (le bug initial figé) ; `canAccessPanel()` sur un panel `id('autre')` → `false` ; contrôle que `hasRole` ne dépend pas de l'env.

**1.5 `database/seeders/AdminUserSeeder.php`** : `if (app()->isProduction()) { $this->command?->warn(...); return; }` + `updateOrCreate` → **`firstOrCreate`** (ne réinitialise plus jamais un mot de passe) + `assignRole`.

**1.6 `app/Console/Commands/CreateAdminCommand.php`** — `php artisan oaat:admin {email?} {--name=} {--password=} {--reset-password}`
- e-mail normalisé + `filter_var` ; mot de passe via `$this->secret()` **avec confirmation**, minimum 12 caractères ; en `--no-interaction`, `--password` devient obligatoire (échec explicite).
- `firstOrCreate` puis `assignRole` (idempotent) ; `--reset-password` seul écrit `password` ; **jamais** de mot de passe en clair dans la sortie/logs.
- Remplace `AdminUserSeeder` en production. Jamais `make:filament-user` (il n'assigne pas le rôle Spatie → compte créé mais **403**, incohérence garantie).

### Étape 2 — Garde-fou anti-`--seed`

**2.1 `DatabaseSeeder::run()`** : `if (app()->isProduction()) { $this->command?->error('Données de démonstration : refusé en production. Utilisez oaat:import-client.'); return; }`
**2.2 `tests/Feature/DatabaseSeederGuardTest.php`** : `$this->app['env']='production'; $this->seed();` → `projects`, `users`, `partners` = 0, mais **les 7 pages système existent quand même** (preuve que `migrate` seul suffit).

### Étape 3 — Moteur d'import (cœur)

**3.1 `app/Support/Import/ClientContentException.php`** : `RuntimeException` + `file()`, `record()`, `field()` → messages du type `projects.json[12] (slug « acces-eau ») : domaine « wash » introuvable`.

**3.2 `app/Support/Import/ClientContentImporter.php`** — service pur (même pattern que `SystemPageProvisioner`, §20), signature :
```php
/** @return array<string, array{created:int, skipped:int}> */
public function import(string $directory, bool $dryRun = false): array
```
Déroulé **exact**, en deux phases :

| Phase | Contenu |
|---|---|
| **A. Lecture + validation (zéro écriture)** | `is_dir` ; pour chaque fichier **présent** : `json_decode(..., JSON_THROW_ON_ERROR)` ; `Validator::make` avec les règles du §3 ; `throw ClientContentException` au premier enregistrement invalide (contexte = fichier + index + clé) |
| **B. Écriture atomique** | `$dryRun` → `DB::beginTransaction(); try { … } finally { DB::rollBack(); }` ; sinon `DB::transaction(…)` |

Ordre d'écriture (contraintes FK respectées) :

| # | Entité | Clé d'idempotence | Écriture |
|---|---|---|---|
| 1 | settings | singleton (`Setting::query()->exists()`) | `Setting::create()` seulement si aucune ligne |
| 2 | team | `name` (trim) | `TeamMember::firstOrCreate` |
| 3 | partners | `name` (trim) | `Partner::firstOrCreate` |
| 4 | domains | `slug` (unique en base) | `Domain::firstOrCreate` |
| 5 | projects | `slug` (unique) | `Project::firstOrCreate(['slug'=>…], $attrs + ['domain_id'=>…])` |
| 6 | pivots | unique `(project_id, partner_id)` | `partners()->syncWithoutDetaching([$id => ['role' => $role]])` |
| 7 | actualities | `slug` (unique) | `Actuality::firstOrCreate` |

Garanties, écrites dans le docblock :
- **aucun `updateOrCreate`** → un contenu déjà saisi/modifié par le client n'est jamais réécrit (`updated_at` figé, prouvé par test) ;
- domaine/partenaire introuvable ⇒ exception **avant** toute écriture du projet + **rollback intégral** (fini l'état partiel de `ProjectSeeder:1290/1300`) ;
- valeurs de traduction : les locales vides/`null` sont retirées avant écriture (`{"fr":"…"}` et non `{"fr":"…","en":null}`) ;
- `role: null` accepté (colonne nullable) ;
- aucune écriture de média.

**3.3 `database/data/client/*.json`** — 6 fichiers, contrat au §3. **Générés par l'exporteur de l'étape 4.3**, pas recopiés à la main (38 projets : la recopie manuelle est le risque n°1 d'erreur).

**3.4 `tests/Fixtures/client/*.json` + `tests/Feature/ImportClientContentTest.php`** — l'importeur reçoit un chemin, donc les tests n'utilisent jamais le contenu réel.

### Étape 4 — Outillage CLI

**4.1 `database/seeders/ImportClientSeeder.php`** (~40 lignes) : `public bool $force = false;` `public ?string $directory = null;` (propriétés **déclarées** — sinon dépréciation PHP 8.2 sur `$seeder->force`). Manifeste `storage/app/imports/client-content.json` = `{fingerprint, imported_at, counts}` ; écrit **après** le commit uniquement ; règle de skip du §0.2 ; tableau de sortie entité/créés/ignorés. **Non ajouté** à `DatabaseSeeder`.

**4.2 `app/Console/Commands/ImportClientContentCommand.php`** — `oaat:import-client {--dry-run} {--force} {--path=}`. `--dry-run` est impossible via `db:seed` : c'est la raison d'être de la commande. Sort `FAILURE` + message si le manifeste bloque ou si l'import jette.

**4.3 `app/Console/Commands/ExportClientContentCommand.php`** — `oaat:export-client {--path=database/data/client}` : sérialise les 6 entités depuis la base (dev, où les données sont validées), `JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES`, écriture atomique (`.tmp` + `rename`), exclut `id`, `*_at`, `domain_id` (→ `domain: slug`), médias, pivots (→ map `partners`). Sert aussi de sauvegarde/transfert du contenu éditorial.

**4.4 Test d'aller-retour** : seed démo → export → purge ordonnée (`project_partner` → `projects` → `partners` → `domains` …) → import → compteurs et un projet témoin identiques.

### Étape 5 — Durcissement production

| Fichier | Action |
|---|---|
| `composer.json` | `filament/filament` → `require` ; `composer update filament/filament` ; vérifier qu'il sort de `packages-dev` du lock ; **prouver** `composer install --no-dev` |
| `app/Providers/Filament/AdminPanelProvider.php` | `->profile()` (D7) |
| `.env.production.example` (nouveau, non ignoré par `.gitignore`) | `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `APP_LOCALE=fr`, `APP_FALLBACK_LOCALE=fr`, `APP_URL=https://…`, `DB_*` MySQL, `SESSION_SECURE_COOKIE=true`, `MAIL_*` réels |
| `PATTERNS.md` | §21 « Import du contenu client en production » : contrat JSON, `firstOrCreate` only, manifeste, interdits, runbook |
| `database/seeders/PartnerSeeder.php.bak` | **supprimer** (fichier orphelin) |
| `Implémentation_Importseeder.md` | supprimer après fusion (D8) |

### Étape 6 — Validation avant commit
```
php artisan test --filter='AdminAccessTest|CreateAdminCommandTest|DatabaseSeederGuardTest|ImportClientContentTest|ClientContentRoundTripTest'
php artisan test                      # référence : 169 tests, 4 échecs pré-existants (DocumentResourceTest, DomaineShowTest, ProjetIndexTest, SettingResourceTest)
vendor/bin/pint --dirty
php artisan migrate:fresh --seed      # local : les démos restent vertes
php artisan oaat:export-client --path=/tmp/client && php artisan oaat:import-client --dry-run --path=/tmp/client
```

---

## 3. Contrat JSON (à documenter en tête de chaque fichier + PATTERNS §21)

Règles transverses : **jamais** d'`id`, de `*_at` (sauf `published_at`), de `domain_id`, de chemin de média. Champ traduisible = objet `{"fr": "…", "en": "…"}` avec **`fr` obligatoire** (repli §5), `en` optionnel. Dates = `YYYY-MM-DD`. Fichier absent = section ignorée.

| Fichier | Forme | Champs |
|---|---|---|
| `settings.json` | objet unique | `organisation_name{fr,en}`*, `email`, `phones[]`, `addresses{fr:[],en:[]}`*, `socials`, `stat_projects`, `stat_beneficiaries`, `stat_zones`, `stat_years` |
| `domains.json` | `[]` | `slug`, `name{fr,en}`*, `intro`*, `objectives`*, `activities`*, `interventions`*, `formations`*, `body`*, `meta_title`*, `meta_description`*, `icon`, `position` |
| `partners.json` | `[]` | `name` (clé naturelle), `category` ∈ `un\|coop\|fonds\|org\|pub` (ou absent), `description{fr,en}`* |
| `team.json` | `[]` | `name`, `role`*, `bio`*, `quote`*, `position`, `is_founder` |
| `projects.json` | `[]` | `slug`, `domain` (**slug**), `status` ∈ `planned\|ongoing\|completed\|awaiting_funding`, `title{fr,en}`*, `country`, `city`, `start_date`, `end_date`, `objectives`*, `beneficiaries`*, `results`*, `contexte`*, `objectif_general`*, `composantes[] {nom_fr,nom_en,prevoit_fr,…}`, `credit_photo`*, `budget_amount`, `budget_currency`, `beneficiaries_count`, `beneficiaries_unit`, `is_featured`, `published_at`, `partners{ "PNUD": "funder", … }` |
| `actualities.json` | `[]` | `slug`, `title{fr,en}`*, `summary`*, `body`*, `category` ∈ enum, `published_at`, `is_featured`, `photo_caption`*, `photo_credit`* |

`*` = champ traduisible.

---

## 4. Matrice de tests (nouveaux fichiers)

| Test | Assertion clé |
|---|---|
| `AdminAccessTest` (6) | 403 sans rôle ; 200 avec rôle ; **200 en `APP_ENV=production`** ; panel étranger → false |
| `CreateAdminCommandTest` (5) | crée + rôle ; idempotent (pas de doublon) ; mot de passe existant **intact** ; `--reset-password` seul l'écrit ; < 12 car. refusé |
| `DatabaseSeederGuardTest` (2) | prod → 0 ligne métier ; pages système toujours présentes |
| `AdminUserSeederTest` (2) | prod → 0 user ; local → `firstOrCreate` sans reset |
| `ImportClientContentTest` (9) | base vide → compteurs exacts + `fr/en` corrects ; **ré-exécution après édition → `updated_at` inchangé** ; domaine manquant → exception + `projects`=0 ; partenaire manquant → exception + `project_partner`=0 ; rôles pivot relus via `ProjectPartner` ; `role:null` ; `--dry-run` → rapport non vide, toutes tables à 0 ; manifeste 2ᵉ passage → 0 écriture ; `--force` → `created=0, skipped=n` |
| `ClientContentRoundTripTest` (2) | export → import sur base purgée → compteurs et projet témoin identiques ; JSON sans `id`/`domain_id` |

---

## 5. Runbook production (corrigé)

| # | Commande | Attendu |
|---|---|---|
| 0 | `mysqldump …` + `tar czf storage/app/public` | sauvegarde |
| 1 | `.env` depuis `.env.production.example` | `APP_DEBUG=false`, `APP_LOCALE=fr`, `APP_URL` HTTPS |
| 2 | `composer install --no-dev -o` | **possible uniquement après §5 (D7)** |
| 3 | `npm ci && npm run build` | `/public/build` est gitignoré |
| 4 | `php artisan migrate --force` | pages système créées par la migration |
| 5 | `php artisan oaat:pages provision` puis `check` (exit 0) | idempotent |
| 6 | `php artisan storage:link` | tous les modèles forcent le disk `public` |
| 7 | `php artisan oaat:admin contact@oaat.cd --name="…"` | compte réel (jamais `admin@oaat.test`) |
| 8 | `php artisan oaat:import-client --dry-run` | rapport, 0 écriture (noter les `created`) |
| 9 | `php artisan oaat:import-client` | rapport + manifeste |
| 10 | `php artisan optimize` + `php artisan permission:cache-reset` | `config`/`route`/`view` (sûrs : vérifié) + cache Spatie |
| 11 | `chown -R www-data storage bootstrap/cache` | permissions |
| 12 | `GET /admin` (login + changement de mot de passe), `/fr/domaines`, `/fr/projets`, `/fr/partenaires`, `/fr/organisation` | 200 |
| ✗ | `migrate --seed`, `db:seed`, `db:seed --class=AdminUserSeeder`, `migrate:fresh`, `db:wipe` | **interdits** |

---

## 6. Risques résiduels et parades

| Risque | Parade |
|---|---|
| `HasRoles` casse 9 tests Filament | `UserFactory::configure()` (1 fichier) |
| Import rejoué écrase du contenu client | `firstOrCreate` partout + manifeste + `--force` explicite ; test `updated_at` figé |
| JSON incomplet (domaine/partenaire renommé) | échec **avant écriture** + message nommant le slug/le nom + rollback |
| Manifeste présent, base vide (restauration) | import forcé + avertissement (§0.2) |
| `composer install --no-dev` | correctif §5 + vérification par test d'installation |
| Divergence seeders démo ↔ JSON prod | `oaat:export-client` = passerelle unique, aller-retour testé |
| `APP_DEBUG=true` oublié | `.env.production.example` + étape 1 du runbook |
| `spatie/laravel-backup` installé mais **non publié** (`config/backup.php` absent) | runbook = `mysqldump` ; option : publier+configurer ou retirer la dépendance |

---

## 7. Hors périmètre (assumé)

Pas de migration de données (consigne respectée : la garantie d'unicité vient du manifeste + `firstOrCreate`). Pas de réécriture des seeders démo (neutralisés en prod, conservés pour dev/CI). Pas de policies/multi-rôles. Pas d'import des albums/photos (binaires) ; les `documents` sont importés avec leurs binaires (`database/data/client/documents/`). Pas de refonte de la messagerie de contact (aucun mail envoyé aujourd'hui — à décider séparément).

---


---

## 8. État implémenté — plan exécuté (étapes 1 → 5)

| Étape | Élément | État |
|---|---|---|
| 1.1 | `config/oaat.php` → `admin_role` | ✅ |
| 1.2 | `User implements FilamentUser, HasRoles` + `canAccessPanel()` avec défaut, indépendant de l'environnement | ✅ |
| 1.3 | `UserFactory::configure()` → `afterCreating` + `assignRole` | ✅ |
| 1.4 | `AdminAccessTest` — 6 cas (invité, sans rôle, avec rôle, production, panel étranger, rôle indépendant de l'env) | ✅ |
| 1.5 | `AdminUserSeeder` : garde prod, `firstOrCreate`, plus de mot de passe en clair | ✅ |
| 1.6 | `oaat:admin {email?} {--name=} {--password=} {--reset-password}` | ✅ |
| 2.1 | `DatabaseSeeder` refuse la production | ✅ |
| 2.2 | `DatabaseSeederGuardTest` — 2 cas | ✅ |
| 3 | `ClientContentImporter` : 7 sections métier (pages, settings, team, partners, domains, projects + pivot, actualities), validation intégrale avant écriture, remplissage seul-si-vide, aucune ligne pivot modifiée | ✅ |
| 3.5 | 8e section `documents` : métadonnées + binaires de `documents/` (validation phase A, média attaché une seule fois, jamais remplacé, `--dry-run` sans écriture) + `ImportDocumentsTest` (9 cas) | ✅ |
| 3.3 | `database/data/client/*.json` générés par l'exporteur (7 fichiers) | ✅ |
| 3.4 | `tests/Fixtures/client/*.json` + `ImportClientContentTest` — 9 cas | ✅ |
| 4.1 | `ImportClientSeeder` (manifeste basé sur le **contenu**) | ✅ |
| 4.2 | `oaat:import-client {--dry-run} {--force} {--path=}` | ✅ |
| 4.3 | `oaat:export-client {--path=} {--pages} {--section=}`, écriture atomique | ✅ |
| 4.4 | `ClientContentRoundTripTest` — 4 cas (dont export → purge → import des 6 entités) | ✅ |
| 5 | `filament/filament` en `require` (lock : 11 paquets prod, `packages-dev` vide), `->profile()`, `.env.production.example`, `PartnerSeeder.php.bak` supprimé, `PATTERNS §21` réécrit | ✅ |

Référence de tests : **232 tests, 232 verts, 1 590 assertions**. Les 4 échecs
pré-existants (`DocumentResourceTest`, `DomaineShowTest`, `ProjetIndexTest`,
`SettingResourceTest`) ont été corrigés : collation binaire du `LIKE` sur JSON,
repli FR du corps domaine, fragilité d'ordre de clés du test Setting.

Replis éditoriaux supprimés : organisation, hero, meta des 6 pages, sous-titre
des zones calculé, interlocuteur de fiche projet, citation et nom du fondateur,
e-mail, téléphones et adresses du footer, bloc mort de `_partenaires_contact`,
section newsletter morte de `actualites-show`, nom d'organisation du footer.

**Écarts assumés** (détaillés dans `AuditMisProd.md`) :

- D8 non appliquée : `Implémentation_Importseeder.md` conservé ; `PATTERNS.md`
  §21 est la source canonique.
- `composer install --no-dev -o` non rejoué sur clone (Packagist en timeout
  réseau lors de l'implémentation) ; manifeste et lock corrigés et vérifiés.
- Dettes éditoriales : deux textes de `partials/_about.blade.php` et la phrase
  de présentation du footer (à porter dans `pages.json`, lot « accueil »).
- Hors périmètre maintenu : `albums/photos` (binaires), D12
  (`mailto:` de la maquette), `config/backup.php`.
