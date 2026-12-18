# Audit de mise en production — état après implémentation

**Verdict : les trois bloquants de démarrage sont levés.** Le site peut être
ouvert avec son contenu réel par `migrate` + `oaat:import-client`, sans seeder.
Restent deux décisions produit (Tailwind CDN, sauvegardes) et deux dettes
éditoriales explicitement consignées.

Référence de tests : **223 tests, 219 verts, 1 542 assertions**. Les 4 échecs
sont les 4 pré-existants, inchangés : `DocumentResourceTest`,
`DomaineShowTest`, `ProjetIndexTest`, `SettingResourceTest`.

---

## A. Bloquants de l'audit initial — LEVÉS

### A1 — `composer install --no-dev` détruisait le site → corrigé

- `composer.json` : `filament/filament` est passé de `require-dev` à
  **`require`** (ligne 10).
- `composer.lock` : les 11 paquets Filament sont désormais dans `packages`
  (`actions`, `filament`, `forms`, `infolists`, `notifications`,
  `query-builder`, `schemas`, `spatie-laravel-media-library-plugin`,
  `support`, `tables`, `widgets`) ; **plus aucun dans `packages-dev`**.
- Preuve locale : `php -r "require 'vendor/autoload.php';
  var_dump(class_exists('Filament\Panel'));"` → `bool(true)`.
- **Reste à prouver** : `composer install --no-dev -o` sur un clone. Tenté ici,
  Packagist a répondu `curl error 28` (timeout réseau) ; l'installation locale
  n'a pas été altérée. À rejouer en CI **avant** le premier déploiement.

### A2 — `/admin` sans contrôle d'accès → corrigé

| Élément | État |
|---|---|
| `config/oaat.php` → `admin_role` (source unique du nom du rôle) | ✅ |
| `User implements FilamentUser, HasRoles` + `canAccessPanel()` avec **défaut** `config('oaat.admin_role', 'admin')` | ✅ |
| Décision identique dans **tous** les environnements (`env=production` testé) | ✅ |
| `UserFactory::configure()` → `afterCreating` + `assignRole` (les 9 tests Filament restent inchangés) | ✅ |
| `php artisan oaat:admin {email?} {--name=} {--password=} {--reset-password}` | ✅ |
| `AdminUserSeeder` : `firstOrCreate`, garde prod, **plus de mot de passe en clair** (`Oaat2026` supprimé) | ✅ |
| `->profile()` : le client peut changer son mot de passe sans messagerie | ✅ |

Preuves : `AdminAccessTest` (6 cas dont production et panel étranger),
`CreateAdminCommandTest` (5 cas : création + rôle, idempotence, mot de passe
existant intact, `--reset-password`, < 12 caractères refusé),
`AdminUserSeederTest` (2 cas : refus en production, non-réinitialisation).

### A3 — base vierge vide hors pages → corrigé

- `ClientContentImporter` couvre désormais **7 sections** : `pages`,
  `settings`, `team`, `partners`, `domains`, `projects` (+ pivot
  `project_partner`), `actualities`.
- `oaat:export-client` sérialise **les 7 sections** (`--section=` pour une
  seule) et a généré `database/data/client/*.json` **depuis la base de
  développement** : 7 pages, 1 settings, 1 membre, 25 partenaires, 9 domaines,
  38 projets, 2 actualités.
- Contrat : fichier absent = section ignorée ; `_readme` ignoré ; traductions
  `{fr, en}` avec **`fr` obligatoire** ; `projects.domain` = slug,
  `projects.partners` = `{ "Nom": "funder" | "implementer" | null }` ; interdits
  `id`, `domain_id`, `created_at`, `updated_at`.
- Garanties : validation **intégrale avant écriture** (domaine ou partenaire
  introuvable ⇒ zéro écriture), **jamais `updateOrCreate`**, remplissage
  seul-si-vide par champ et par langue, une ligne pivot existante n'est jamais
  modifiée, `--dry-run` sans écriture, manifeste non bloquant.
- Preuves : `ImportClientContentTest` (9 cas), `ClientContentRoundTripTest`
  (4 cas : contrat JSON sans identifiant/horodatage, export → purge → import à
  l'identique sur les 6 entités et le projet témoin), `PageContentImportTest`
  (7 cas).
- Vérification sur la base de développement : `oaat:import-client --dry-run`
  → **0 valeur remplie, tout conservé** (contrat non destructif respecté).
- **Action restante** : `git add database/data tests/Fixtures` — ces fichiers
  sont nécessaires au déploiement (un `git pull` doit les embarquer).

---

## B. Importants de l'audit initial — statut

| # | Constat initial | Statut |
|---|---|---|
| B1 | Le manifeste ne testait que l'existence des lignes (les 7 pages existent toujours) | ✅ `missingTargets()` teste désormais le **contenu** (pages sans aucun champ éditorial, sections dont le nombre de lignes est inférieur au JSON) |
| B2 | `.env.production.example` absent | ✅ créé (`APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `APP_LOCALE=fr`, MySQL, `SESSION_SECURE_COOKIE=true`, SMTP) |
| B3 | Tailwind chargé par CDN, build Vite inutilisé | ⏸ **non traité** — décision produit (assumer le CDN ou porter le thème dans `@theme`) |
| B4 | Pas de `->profile()` | ✅ ajouté |
| B5 | `DatabaseSeeder` sans garde prod | ✅ garde `app()->isProduction()` + `DatabaseSeederGuardTest` (2 cas : 0 ligne métier, 7 pages présentes) |
| B6 | `spatie/laravel-backup` installé mais non configuré | ⏸ **non traité** — runbook = `mysqldump` manuel ; option : publier `config/backup.php` ou retirer la dépendance |

---

## C. Hygiène

- ✅ `database/seeders/PartnerSeeder.php.bak` supprimé (fichier orphelin
  pourtant versionné).
- ✅ Repli du nom d'organisation dans `_footer` retiré : le nom vient de
  `settings.json` ; absent = ligne omise (plus aucun fait client dans la vue).
- ⏳ `tests/Fixtures/` et `database/data/client/` ne sont toujours pas
  versionnés (`git status` → `??`) : **action obligatoire avant livraison**.
- ⏳ `database/migrations/2026_12_08_225700_add_photo_fields_to_actualities_table.php.php`
  (double extension) : encore à renommer — **uniquement avant le premier
  `migrate` de production**, jamais après (le nom est l'entrée de la table
  `migrations` ; un renommage tardif rejouerait la migration).
- ℹ️ `FilamentInfoWidget` conservé sur le tableau de bord (affiche la version
  de Filament). À retirer si l'on ne veut pas cette information en production.
- ℹ️ `Implémentation_Importseeder.md` conservé : `PATTERNS.md` §21 est
  désormais la **source canonique** du contrat d'import. La décision D8 du plan
  (suppression du brouillon) n'est pas appliquée sans validation explicite.

---

## D. Dettes éditoriales assumées

Deux textes institutionnels restent dans des vues — ils **s'affichent
toujours** (ce ne sont plus des replis conditionnels), mais ce sont des faits
client :

1. `partials/_about.blade.php` : titre + paragraphe « Mission / Organisation »
   de l'accueil.
2. `partials/_footer.blade.php` : phrase de présentation
   « Aménagement des territoires et développement durable… depuis 1995 ».

À déplacer vers `pages.json` (page `accueil`) lors du lot « contenu d'accueil ».

---

## E. Runbook de production (définitif)

| # | Commande | Attendu |
|---|---|---|
| 0 | `mysqldump` + `tar czf storage/app/public` | sauvegarde |
| 1 | `cp .env.production.example .env` puis renseigner | `APP_DEBUG=false`, `APP_LOCALE=fr`, `APP_URL` HTTPS |
| 2 | `php artisan key:generate` | clé propre au serveur |
| 3 | `composer install --no-dev -o` | **possible** : Filament est en `require` (à re-prouver sur clone) |
| 4 | `php artisan migrate --force` | 7 pages système créées par la migration |
| 5 | `php artisan oaat:pages provision` puis `oaat:pages check` | idempotent, exit 0 |
| 6 | `php artisan storage:link` | tous les modèles forcent le disk `public` |
| 7 | `php artisan oaat:admin contact@oaat.cd --name="…"` | compte réel + rôle (jamais `admin@oaat.test`) |
| 8 | `php artisan oaat:import-client --dry-run` | rapport, **0 écriture** ; relire les compteurs |
| 9 | `php artisan oaat:import-client` | rapport + manifeste |
| 10 | `php artisan optimize` + `php artisan permission:cache-reset` | config/route/view + cache Spatie |
| 11 | `chown -R www-data storage bootstrap/cache` | permissions |
| 12 | `GET /fr/ /fr/domaines /fr/projets /fr/partenaires /fr/organisation /fr/contact`, `/admin` | 200 et **contenus réels** ; changement de mot de passe via Profile |
| ✗ | `migrate --seed`, `db:seed`, `migrate:fresh`, `db:wipe` | **interdits** (garde en place, mais la règle reste) |

Le build Vite (`npm ci && npm run build`) n'est utile **que** si la décision B3
est tranchée en faveur du thème local ; aujourd'hui le site dépend du CDN
Tailwind.

---

## F. Checklist Go/No-Go actualisée

```
[x] filament/filament en require (lock : packages, packages-dev vide)
[x] php -r "class_exists(Filament\Panel)" → true
[ ] composer install --no-dev -o sur clone      → à rejouer (réseau)
[x] migrate --force                             → 7 pages (test dédié)
[x] oaat:pages provision && oaat:pages check    → exit 0
[x] oaat:admin                                  → compte + rôle (tests)
[x] import multi-sections                       → 7 fichiers JSON générés
[x] --dry-run                                   → 0 écriture (vérifié sur dev)
[x] manifeste basé sur le contenu                → missingTargets()
[x] DatabaseSeeder refusé en production         → test dédié
[x] ->profile()                                 → changement de mot de passe
[ ] git add database/data tests/Fixtures        → À FAIRE
[ ] migration .php.php renommée                 → AVANT le premier migrate prod
[ ] décision Tailwind (CDN assumé ou thème local)
[ ] sauvegardes (config/backup.php ou mysqldump documenté)
[ ] dettes éditoriales _about + phrase du footer → lot « accueil »
```

---

## G. Ce qui reste, par ordre

1. **Versionner** `database/data/client/*.json` et `tests/Fixtures/client/*.json`.
2. **Renommer** la migration `.php.php` avant le premier `migrate` de prod.
3. **Prouver** `composer install --no-dev -o` sur un clone (réseau/CI).
4. **Trancher** B3 (Tailwind CDN ou thème local) et B6 (sauvegardes).
5. **Porter** les deux dettes éditoriales (`_about`, phrase du footer) dans
   `pages.json` lors du lot « accueil ».
6. Poursuivre les décisions en suspens du plan : D12 (`mailto:` hérité de la
   maquette dans le JS de partage).


