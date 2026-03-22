<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Reference

- Standardisation backend: `backend/STANDARDISATION.md`

## Operations Notes (Sprint 5)

### Contacts — Import CSV (company upsert + link)
- Endpoints: `POST /api/v1/contacts/import/preview`, `POST /api/v1/contacts/import/execute`
- Mapping supports contact fields and company_* virtual fields:
  - Contact: `first_name`, `last_name`, `email`, `phone`, `owner_id`, `team_id`, `notes`
  - Company: `company_id`, `company_name`, `company_website`, `company_domain`, `company_sector`, `company_city`, `company_region`, `company_country`
- Behavior: if any of `company_name/domain/website` is provided, the API upserts the Company (domain is derived from website if missing), updates attributes, then links the created Contact.
- Options: auto‑detect delimiter; `has_header` true/false; supports JSON or multipart payloads.

### Deals — Pipelines Admin (CRUD + reorder)
- Read: `GET /api/v1/pipelines`, `GET /api/v1/pipelines/{pipeline}/stages`
- Admin: `POST /pipelines`, `PUT /pipelines/{pipeline}`, `DELETE /pipelines/{pipeline}`; stages: `POST /pipelines/{pipeline}/stages`, `PUT /stages/{stage}`, `DELETE /stages/{stage}`
- Reorder stages: `PATCH /pipelines/{pipeline}/stages/reorder` with body `{ order: [stageIds...] }`
- RBAC: `deals.view` to read; `deals.update/deals.delete` to manage; team scope enforced by registrar (Spatie teams).

### RBAC — Administration
- Endpoints (protected by `roles.manage`):
  - `GET /rbac/permissions`, `GET /rbac/roles?include_permissions=1[&team_id=...]`
  - `GET /rbac/users/{user}/roles[?team_id=...]`
  - `POST /rbac/users/{user}/roles` (assign), `DELETE /rbac/users/{user}/roles/{role}` (revoke)
  - `PUT /rbac/roles/{role}/permissions` (sync), `POST /rbac/roles` (create), `POST /rbac/roles/duplicate`, `DELETE /rbac/roles/{role}`
- Frontend: page `/admin/rbac` visible to users with `roles.manage`.

---

## Global Search (Meilisearch) — S2

- Intégration optionnelle Meilisearch avec fallback SQL.
- Objectif perf: P95 < 150 ms (requêtes côté moteur) pour `GET /api/v1/search`.
- Filtres RBAC côté moteur: `team_id` appliqué si l’utilisateur ne possède pas `*.view_all`.

### Activer Meilisearch
- .env:
  - `MEILI_ENABLED=true`
  - `MEILI_HOST=http://127.0.0.1:7700`
  - `MEILI_KEY=...`
- Observers: indexation automatique de `contacts`, `leads`, `companies`, `deals`.
- Fallback: si Meili indisponible, le contrôleur bascule sur SQL (limité, LIKE).

### Endpoints
- `GET /api/v1/search?q=&types=contacts,leads,companies,deals&limit=&all_teams=`
  - RBAC: scoping équipe par défaut; `all_teams=true` nécessite `*.view_all`.

## Kanban Deals — S2

- Tables: `pipelines`, `stages`, `deals` (+ index `stage_id`, `team_id`).
- Endpoints:
  - `GET /api/v1/pipelines`
  - `GET /api/v1/pipelines/{id}/stages`
  - `GET/POST/PUT/DELETE /api/v1/deals`
  - `PATCH /api/v1/deals/{id}/move`
- RBAC: `deals.view` pour lire, `deals.view_all` pour lever le scoping équipe, CRUD via `deals.*`.
- Broadcast: événement `deal.stage_changed` (canal privé `teams.{teamId}`).

## Convert Lead → Deal — S2

- `POST /api/v1/leads/{id}/convert` (idempotent): crée/retourne `{ contact, deal }`.
- Déduplication par email/téléphone; pipeline par défaut.

## Activities — S2

- Table `activities` (type, subject, due_at, done_at, owner_id, team_id, related*, notes).
- Endpoints: `GET/POST/PUT/DELETE /api/v1/activities`, `POST /activities/{id}/complete`, `POST /activities/{id}/uncomplete`.
- Rappels: job `SendActivityReminder` + scheduler (voir rapport.md section Scheduler & Queue).

## OpenAPI & Tests

- OpenAPI: `composer run openapi:generate` → `storage/api-docs/api-docs.json`.
- Tests Feature (SQLite): Deals (move), Convert Lead, Activities (complete). `php artisan test`.

## Permissions Sprint 3 (Produits/Taxes/Devis)

Pour synchroniser les rôles/permissions (incluant `products.*`, `taxes.*`, `quotes.*`, `quotes.send`, `quotes.export`, `approve_discount`) sur les comptes existants:

- Tous les comptes:

```bash
php artisan accounts:sync-roles
```

- Un compte spécifique (optionnellement une équipe spécifique):

```bash
php artisan accounts:sync-roles --account=01XXXX... [--team=01YYYY...]
```

Après synchronisation, l’endpoint `GET /api/v1/me` doit inclure les nouvelles permissions.

### Factur‑X PDF/A‑3 (optionnel)

Pour activer un rendu PDF Factur‑X de type PDF/A‑3 (meilleure conformité), utilisez TCPDF et le flag de configuration:

- Installer TCPDF (optionnel): `composer require tecnickcom/tcpdf`
- Activer via `.env`: `FR_FACTURX_PDFA=true`

Le service `App\\Services\\France\\FacturxPdfService` tentera d’utiliser TCPDF lorsque disponible et le flag activé. À défaut, un PDF minimal sera généré avec un lien vers l’XML. Remarque: l’implémentation actuelle ajoute l’annotation de fichier et des métadonnées de base; pour une conformité PDF/A‑3 strict certifiée, une lib spécialisée et des métadonnées XMP complètes sont recommandées.

### Branding & Settings

- API (protégé par `roles.manage`):
  - `GET /api/v1/settings/account`: retourne branding + paramètres (locale/currency/timezone)
  - `PATCH /api/v1/settings/account`: met à jour les champs (validations intégrées)
  - `POST /api/v1/settings/account/logo`: upload du logo (png/jpg/webp, 2 Mo max)

- Front: page `/admin/settings` pour téléverser le logo, définir les couleurs (variables CSS `--brand-primary` et `--brand-secondary`) et les pieds de page PDF/E‑mail.

### Si l’utilisateur n’hérite pas des nouvelles permissions

Selon la configuration d’équipes (Spatie teams), il peut être nécessaire de (ré)assigner le rôle à l’utilisateur pour l’équipe courante:

```bash
php artisan users:assign-role --user=2 --role=owner --team=01k7p70x2zt9z4dx7aysbfwkm7
php artisan permission:cache-reset
```

Relancez ensuite `GET /api/v1/me`.

## Données de démo — Module Devis

Générer rapidement des devis de démonstration (produits, taxes, devis + lignes) pour un compte/équipe/utilisateur:

```bash
# Exemple avec vos IDs connus
php artisan quotes:demo \
  --account=01k7p70x2wsr44qpmhafs8j3kg \
  --team=01k7p70x2zt9z4dx7aysbfwkm7 \
  --user=2 \
  --quotes=12 --products=10 --companies=5 --contacts=5
```

Effet:
- Taxes: TVA 0/10/20% si absentes
- Produits: n éléments (prix aléatoires, taxe associée)
- Devis: q éléments (statuts variés draft/sent/accepted/declined), 2–5 lignes par devis, totaux recalculés, PDF généré pour sent/accepted/declined

## PDF — Génération réelle (optionnelle)

Par défaut, un aperçu HTML est enregistré avec extension `.pdf`. Pour générer de **vrais PDF** compatibles avec les visionneuses (Preview, Chrome, etc.), installez Dompdf:

```bash
composer require barryvdh/laravel-dompdf
```

Le service détecte automatiquement Dompdf et produit un PDF binaire dans `storage/app/public/quotes/*.pdf` accessible via `/storage/quotes/*.pdf`.

### Régénérer les PDF existants

Pour re‑générer les PDF de tous les devis (par compte/équipe facultatif):

```bash
# Tous les devis
php artisan quotes:pdf:regenerate

# Pour un compte/équipe spécifiques
php artisan quotes:pdf:regenerate --account=01XXXX --team=01YYYY

# Un sous-ensemble (IDs)
php artisan quotes:pdf:regenerate --ids=01AAA 01BBB 01CCC
```

Les fichiers sont écrasés si le même nom (numéro) existe.

Seeders unitaires (exécutables indépendamment via `db:seed`). Pour cibler un compte/équipe/utilisateur précis, exportez des variables d’environnement:

```bash
# Taxes uniquement
SEED_ACCOUNT_ID=01k7p70x2wsr44qpmhafs8j3kg php artisan db:seed --class="Database\\Seeders\\TaxesSeeder"

# Produits uniquement (crée aussi les taxes si absentes)
SEED_ACCOUNT_ID=01k7p70x2wsr44qpmhafs8j3kg SEED_TEAM_ID=01k7p70x2zt9z4dx7aysbfwkm7 SEED_USER_ID=2 \
  php artisan db:seed --class="Database\\Seeders\\ProductsSeeder"

# Devis uniquement (crée produits/taxes/clients min si absents)
SEED_ACCOUNT_ID=01k7p70x2wsr44qpmhafs8j3kg SEED_TEAM_ID=01k7p70x2zt9z4dx7aysbfwkm7 SEED_USER_ID=2 \
  php artisan db:seed --class="Database\\Seeders\\QuotesSeeder"
```

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
