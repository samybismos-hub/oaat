## Audit de mise en production — verdict

**NO-GO aujourd'hui.** Le site *démarre* (`migrate` seul suffit bien à créer les 7 pages, prouvé par test), mais trois points empêchent une mise en ligne réelle, et le document `Implémentation_Importseeder.md` décrit pour l'essentiel un plan **non exécuté** (seuls son §8 et une partie du §3 correspondent au code livré).

---

## A. Bloquants (à corriger avant toute mise en ligne)

### A1 — 🔴 `composer install --no-dev` met le site à terre

Preuve, pas supposition :

```
composer.lock
PROD (packages)      : filament/spatie-laravel-media-library-plugin, filament/support
DEV  (packages-dev)  : filament/filament, actions, forms, infolists,
                       notifications, query-builder, schemas, tables, widgets
composer.json:20     : "filament/filament": "^5.8"   (dans require-dev)
```

`bootstrap/providers.php:8` enregistre `App\Providers\Filament\AdminPanelProvider`, qui étend `Filament\PanelProvider` — classe absente sans `filament/filament`. Laravel charge **tous** les providers au boot ⇒ **500 sur toutes les URLs**, pas seulement `/admin`, et `post-autoload-dump` (`php artisan filament:upgrade`, `composer.json:60`) échoue aussi.

- **Attention précision** : le plugin media (`require`) ne dépend que de `filament/support` — il ne « tire » pas Filament. C'est bien tout le bloc qui est dev-only.
- **Correctif** : `composer require --update-with-all-dependencies "filament/filament:^5.8"` puis vérifier que les 9 packages sont passés dans `packages`, et **prouver** par `composer install --no-dev -o` sur un clone + `php -r "var_dump(class_exists(Filament\\Panel::class));"`.
- **Contournement immédiat** (si tu dois déployer cette semaine) : `composer install` complet, vendor copié tel quel. Ça marche, mais ça embarque phpunit/pint/collision en prod — dette de sécurité et de taille.

### A2 — 🔴 `/admin` sans contrôle d'accès, et aucun moyen propre de créer le compte client

`app/Models/User.php:15` — `class User extends Authenticatable`, **pas** d'interface `FilamentUser`, **pas** de `HasRoles`, **pas** de `canAccessPanel()`. `AdminPanelProvider.php:30` se contente de `->login()`. Conséquence : **tout compte authentifié entre dans l'admin** (heureusement, il n'existe aucune route d'inscription ni `UserResource`, donc en pratique seulement les comptes créés par seeder — cf. ci-dessous).

Aggravants vérifiés :

| Fait | Fichier:ligne |
|---|---|
| Aucune commande de création de compte (`ls app/Console/Commands` = 3 commandes : export, import, provision) | — |
| Mot de passe **en clair versionné** `Oaat2026` | `database/seeders/AdminUserSeeder.php:20` |
| `updateOrCreate` ⇒ **réécrit le mot de passe** à chaque `db:seed` | `AdminUserSeeder.php:16` |
| Ce seeder est appelé par `DatabaseSeeder:29` ⇒ `migrate --seed` produit un compte **connu de tous** | `DatabaseSeeder.php:19-30` |
| `config/oaat.php` ne contient **aucune** clé `admin_role` (grep = 0 résultat) | — |
| Tables Spatie migrées, `teams => false`, guard `web` ⇒ rôle utilisable sans migration | `config/permission.php` |

Correctif (lot court, déjà spécifié dans le `.md` étapes 1.1→1.6, **rien n'en est fait**) : `admin_role` dans `config/oaat.php`, `User implements FilamentUser + HasRoles + canAccessPanel()` **avec défaut** `config('oaat.admin_role', 'admin')` (sinon `hasRole(null)` = 500, §0.3 du doc est juste), `UserFactory::afterCreating`, `oaat:admin`, `AdminUserSeeder` → `firstOrCreate` + garde prod + suppression du mot de passe en dur.

### A3 — 🔴 Sur une base vierge, le site est **vide** (l'import ne couvre que les pages)

`app/Support/Import/ClientContentImporter.php:77` :

```php
return ['pages' => $this->transactional($dryRun, fn (): array => $this->applyPages($plan))];
```

Donc en prod : 7 pages avec leurs textes, et **0 domaine, 0 partenaire, 0 projet, 0 membre d'équipe, 0 actualité, 0 `Setting`**.

J'ai vérifié que ce n'est pas un 500 (bon point, ce n'est pas un crash) :
- `_topbar.blade.php:19` garde `isset($settings) && $settings !== null` ;
- `_footer.blade.php` utilise `$settings?->` partout ;
- `AccueilController` utilise `Setting::current()` nullable et `Page::...->first()` ;
- `NoEditorialFallbackTest` **passe** en ne provisionnant que les pages ⇒ l'accueil s'affiche.
- Seuls `firstOrFail()` : `ProjetController:182`, `ActualiteController:64`, `DomaineController:143`, `OrganisationController:26` ⇒ 404 légitimes sur des slugs inexistants.

Donc le rendu est « propre mais vide » : pas d'email, pas de téléphone, pas de logo, pas de chiffres clés, aucune liste remplie, menu « Domaines » vide.

Deuxième point : **`database/data/client/pages.json` n'est pas versionné** (`git status` → `?? database/data/`). Un déploiement par `git clone`/`git pull` n'embarque pas le fichier ⇒ `oaat:import-client` renvoie `Répertoire introuvable` (`ImportClientContentCommand.php:31`).

Deux voies :
1. **Reco** : terminer les 6 sections de l'import (settings, team, partners, domains, projects+pivot, actualities) — c'est le reste du plan §3/§4 du `.md`, contrat déjà éprouvé sur les pages.
2. **Pont dégradé** si tu dois ouvrir le site maintenant : `migrate --seed` **une seule fois sur base vide** (les seeders sont la seule source de contenu aujourd'hui), puis `oaat:admin`/changement de mot de passe immédiat, et interdiction de rejouer les seeders ensuite. Risques : mot de passe connu (A2), et `SettingSeeder:19` / `ProjectSeeder:1294` / `DomainSeeder:500` / `PartnerSeeder:47` / `TeamMemberSeeder:37` sont tous des `updateOrCreate` ⇒ **rejouer écrase le contenu saisi par le client**. C'est exactement ce que le plan veut éviter.

---

## B. Importants (nécessaires pour un lancement propre, non bloquants à l'instant T)

| # | Constat vérifié | Conséquence | Correctif |
|---|---|---|---|
| B1 | Le garde-fou du manifeste ne teste **que l'existence des lignes** : `ImportClientContentCommand.php:54` + `ClientContentImporter::missingTargets()` (`Page::whereIn('slug',…)->pluck('slug')`). Or la migration crée **toujours** les 7 pages ⇒ `missingTargets() === []`. Le §0.2 du `.md` (« skip seulement si les tables contiennent des lignes ») n'est donc **pas** implémenté pour les pages | Déploiement par rsync **avec** `storage/app/imports/client-content.json` (1119 octets, présent en local) sur base vierge ⇒ import **sauté** ⇒ contenu vide, sans erreur | Immédiat : mettre `--force` dans le runbook. Vrai correctif : `missingTargets()` doit tester le **contenu** (ex. pages dont `body`/`hero_title` sont vides) |
| B2 | `.env.production.example` **n'existe pas** ; `.env.example` = `DB_CONNECTION=sqlite`, `APP_LOCALE=en`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `MAIL_MAILER=log` | Copie « naturelle » ⇒ app en anglais, debug exposé, base sqlite | Créer le fichier (non ignoré : `.gitignore:30` n'ignore que `.env.production`) |
| B3 | **Le build Vite n'est pas utilisé** : `layouts/app.blade.php:23` charge `https://cdn.tailwindcss.com` (Play CDN **v3**, avec `tailwind.config` inline `:27…`), la ligne `:24` pointant vers `build/assets/app-*.css` est **commentée** ; `resources/css/app.css:1-8` est un squelette Tailwind **v4** sans aucun token du projet (`Instrument Sans`, pas de couleurs `ink/lake/ochre`…). `public/build/manifest.json` existe mais est gitignoré | Site dépendant d'un CDN externe (hors-ligne ou réseau filtré ⇒ **site non stylé**), CSP impossible, CSS compilé dans le navigateur, avertissement console « not for production ». Le `npm run build` du runbook est actuellement **inutile** | Décision à trancher : (a) assumer le CDN, ou (b) porter le thème (couleurs, polices, keyframes, breakpoints) dans `@theme` de `app.css` + `@vite` ⇒ ~1 lot de travail |
| B4 | Pas de `->profile()` dans `AdminPanelProvider` (grep = 0) | Le client ne peut **pas** changer son mot de passe (pas de reset : `MAIL_MAILER=log`) | `.md` D7, non fait |
| B5 | `DatabaseSeeder` sans garde prod (`.md` D3/étape 2, non fait) | `migrate --seed`/`db:seed` en prod = contenu client écrasé + compte `admin@oaat.test` connu | Garde `app()->isProduction()` + test |
| B6 | `spatie/laravel-backup` est en `require` mais `config/backup.php` **absent** et aucune tâche planifiée (`routes/console.php` = `inspire` seulement) | `backup:run` inutilisable, aucune sauvegarde automatique | Publier/configurer, ou retirer la dépendance ; sinon `mysqldump` manuel documenté |

---

## C. Hygiène / secondaire

- `database/seeders/PartnerSeeder.php.bak` est **versionné** (`git ls-files` le liste) → à supprimer.
- `tests/Fixtures/` **non versionné** (`?? tests/Fixtures/`) : les tests qui en dépendent échouent sur un clone propre / CI.
- `database/migrations/2026_12_08_225700_add_photo_fields_to_actualities_table.php.php` (double extension) : fonctionne (déjà `Ran`), mais **à renommer avant le premier `migrate` de prod**, jamais après (le nom de migration sert d'entrée dans la table `migrations` ⇒ un renommage tardif la rejoue).
- `FilamentInfoWidget` (`AdminPanelProvider:54`) affiche la version de Filament sur le dashboard de prod.
- `_footer.blade.php:49-51` : dernier **repli en dur** (nom de l'organisation) subsistant après le lot 3 — incohérent avec la doctrine « aucun fait client dans les vues » ; c'est du ressort de `settings.json`.
- `partials/_about.blade.php` : titre + paragraphe institutionnels toujours en dur (dette déjà consignée au §8).
- Aucun `Mail::`, aucun `ShouldQueue` (grep = 0) ⇒ **pas de worker à lancer** (bonne nouvelle), mais **le formulaire de contact ne prévient personne** : `ContactController.php:36` et `BesoinController.php:36` stockent en base seulement (consultable dans l'admin « Demandes reçues »). Décision produit à acter.
- Aucune policy / `Gate` (grep = 0 hormis l'enum `DocumentType::Policy`) ⇒ tout compte admin a tous les droits (acceptable aujourd'hui puisqu'il n'y a qu'un rôle).
- Résidus de squelette : `resources/views/welcome.blade.php` (seul usage de `@vite`), commande `inspire`.

Points **validés** (ne pas refaire) : aucun `env()` hors `config/`, aucune closure de route ⇒ `config:cache`/`route:cache` sûrs ; aucun `dd()`/`dump()` ; `public/storage` symlink OK ; `FILESYSTEM_DISK=local` mais les modèles forcent le disque `public` ; `migrate` seul provisionne bien les pages (`2026_12_16_000000_provision_system_pages`) ; `oaat:pages provision` idempotent ; import pages non destructif, validé, testé.

---

## D. Analyse du document `Implémentation_Importseeder.md`

| Affirmation du doc | Réalité code | Verdict |
|---|---|---|
| §0.1 `filament/filament` en require-dev ⇒ `--no-dev` fatal | Confirmé, lock `packages-dev` (§A1) | ✅ **exact et toujours d'actualité** |
| §0.2 « skip seulement si l'empreinte correspond **et** que les tables contiennent des lignes » | Non implémenté : `missingTargets()` ne teste que l'existence des lignes, or la migration les crée toujours | ⚠️ **spécification non tenue** (cf. B1) |
| §0.3 `hasRole(config(...))` sans défaut ⇒ 500 | Pertinent, et aucun `admin_role` n'existe encore | ✅ à appliquer |
| D1 (rôle Spatie), D3 (garde seeder), D7 (`->profile()`) | Aucune trace dans le code | ❌ non faites |
| D5 (JSON versionnés) | `pages.json` existe mais **non versionné** | ❌ à moitié |
| D8 (supprimer le `.md` après fusion) | Deux brouillons non versionnés traînent à la racine | ❌ non fait |
| §2 étapes 1→5 (AdminAccess, oaat:admin, DatabaseSeeder guard, 6 sections, durcissement) | **0 % implémenté** : `User.php` inchangé, 3 commandes seulement, pas de `.env.production.example`, pas de `PATTERNS §21` pour ces sections | ❌ |
| §3 contrat JSON (6 fichiers) | Seul `pages.json` existe ; le contrat réel des pages (objet à clés = slugs, métadonnées `_readme`) **n'y figure pas** | ❌ doc à compléter |
| §4 matrice de tests | Existent : `PageContentImportTest`, `ClientContentRoundTripTest`. Absents : `AdminAccessTest`, `CreateAdminCommandTest`, `DatabaseSeederGuardTest`, `AdminUserSeederTest` | partiel |
| §5 runbook : « référence 169 tests » | Réel : **197 tests**, 193 verts, 4 échecs pré-existants (`DocumentResourceTest`, `DomaineShowTest`, `ProjetIndexTest`, `SettingResourceTest`) ; `oaat:admin` n'existe pas ; `--no-dev` interdit tant que A1 | ⚠️ périmé / inapplicable |
| §8 « état implémenté lot pages » | **Exact** : c'est la seule partie du document qui reflète le code | ✅ mais contredit §4.3 (6 entités) ⇒ deux sources de vérité |

En clair : le document est un **plan**, pas un état. Il contient trois apports précieux à conserver (piège `--no-dev`, skip manifeste, `hasRole(null)`), mais son runbook est inutilisable en l'état et sa référence de tests est fausse.

---

## E. Ce qui reste, dans l'ordre (lots + critères d'acceptation)

**Lot A — Débloquer l'admin (P0, ~0,5 j)**
`composer require filament/filament:^5.8` (lock inclus) · `config/oaat.php` → `admin_role` · `User implements FilamentUser, HasRoles` + `canAccessPanel()` avec défaut · `UserFactory::afterCreating` (évite de toucher 9 tests Filament) · `oaat:admin {email?} {--name=} {--password=} {--reset-password}` · `AdminUserSeeder` → `firstOrCreate` + garde prod + **suppression de `Oaat2026`** · `AdminAccessTest` (6 cas dont `env=production`).
*Acceptation* : `composer install --no-dev -o` sur clone OK ; `/admin` 403 sans rôle, 200 avec, 200 en `APP_ENV=production` ; mot de passe existant jamais réécrit.

**Lot B — Contenu (P0, 1–2 j)**
Sections `settings`, `team`, `partners`, `domains`, `projects` (+ `project_partner`), `actualities` dans `ClientContentImporter` (même contrat : validation intégrale avant écriture, `firstOrCreate`/remplissage seul-si-vide, jamais d'`id`/`*_at`/`domain_id`/média) · `oaat:export-client` étendu · `database/data/client/*.json` **générés par l'exporteur** · fixtures + `ImportClientContentTest` (dont `updated_at` figé) · **`git add database/data tests/Fixtures`**.
*Acceptation* : base vierge + `migrate` + `oaat:import-client` ⇒ 9 domaines / 25 partenaires / 38 projets / équipe / settings / actualités, **et** `/fr/` complet ; ré-import après édition manuelle en admin ⇒ `updated_at` inchangé.

**Lot C — Déploiement (P1, ~0,5 j)**
`.env.production.example` · garde `DatabaseSeeder` · `->profile()` · `config/backup.php` (ou retrait du package) · décision Tailwind (assumer CDN ou porter le thème) · `PATTERNS §21` fusionné avec le `.md`, puis suppression du `.md` (D8) · runbook définitif avec `--force`.

**Lot D — Hygiène (P2, ~1 h)**
`PartnerSeeder.php.bak` supprimé · migration `.php.php` renommée · `FilamentInfoWidget` retiré · repli du nom d'organisation dans `_footer` traité au lot `settings` · brouillons racine supprimés.

---

## F. Checklist Go/No-Go

```
[ ] composer install --no-dev -o   → OK (sinon STOP)
[ ] php -r "var_dump(class_exists(Filament\Panel::class));" → bool(true)
[ ] php artisan migrate --force    → 7 pages créées
[ ] php artisan oaat:pages provision && php artisan oaat:pages check  → exit 0
[ ] php artisan storage:link
[ ] php artisan oaat:admin contact@oaat.cd --name="…"   → compte + rôle
[ ] php artisan oaat:import-client --dry-run  → rapport, 0 écriture
[ ] php artisan oaat:import-client --force    → compteurs non nuls (jamais sauté)
[ ] php artisan optimize && php artisan permission:cache-reset
[ ] chown -R www-data storage bootstrap/cache
[ ] GET /fr/  /fr/domaines  /fr/projets  /fr/partenaires  /fr/organisation  /fr/contact → 200 et **contenus réels**
[ ] /admin : login, changement de mot de passe (profile), création d'un projet de test
[ ] INTERDITS : migrate --seed, db:seed, migrate:fresh, db:wipe
```

**Estimation restante : ~3 à 3,5 jours**, dont ~1,5 jour incompressible avant de pouvoir ouvrir le site avec son vrai contenu (Lots A + B). Le seul reste « mécanique » est le Lot A ; le reste est du volume de données à canaliser.

Si tu veux, je passe en mode Act et j'attaque le **Lot A** en premier (il est autonome, testable, et débloque tout le reste) — dis-moi juste si tu valides la décision D1 (rôle Spatie `admin`) plutôt qu'un `return true`.