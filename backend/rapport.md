# Rapport Backend — Sprint Goal

## État des Sprints (synthèse)

- Sprint 7 — (non référencé dans ce dépôt): statut non documenté ici; besoin du périmètre/critères pour l’évaluer.
- Sprint 9 — Configuration & Branding: livré (gelé).
- Sprint 10 — Pack France: livré (gelé).
- Sprint 12 — Client Portal & RGPD: livré (gelé).

## Mise à jour — 2025-11-03

- RBAC (rôles/permissions)
  - Endpoints d’administration livrés et protégés par `roles.manage`: `GET /rbac/permissions`, `GET /rbac/roles`, `GET/POST/DELETE /rbac/users/{user}/roles`, `PUT /rbac/roles/{role}/permissions`, `POST /rbac/roles` (création), `POST /rbac/roles/duplicate`, `DELETE /rbac/roles/{role}`.
    - Preuves: backend/routes/api.php:148, backend/app/Http/Controllers/Api/V1/RbacController.php:1
  - UI Front dédiée (owner/admin): assigner/révoquer, lister rôles/permissions. Fichier: frontend/src/app/(app)/admin/rbac/page.tsx:1
  - Standardisation des vérifications d’autorisations côté backend via `$user->can()` dans les Policies.

- Teams — gestion des membres
  - Liste et suppression de membres: `GET /teams/{team}/members`, `DELETE /teams/{team}/members/{user}` (policy `view/update`).
    - Preuves: backend/routes/api.php:20, backend/app/Http/Controllers/Api/V1/TeamController.php:236
  - Recherche/annuaire pour autocomplétion Owner: `GET /directory/users` (léger, auth). backend/routes/api.php:167

- Import/Export Contacts
  - Import CSV enrichi: upsert Company via colonnes `company_*` puis liaison Contact↔Company. Test ajouté.
    - Preuves: backend/tests/Feature/Contacts/ContactImportCompanyTest.php:1
  - Export CSV Contacts: `GET /contacts/export` (scoping + négociation Accept).

- Deals/Pipelines/Stages
  - Admin Pipelines + Stages: création/édition/suppression + réordonnancement des étapes (↑/↓) via `PATCH /pipelines/{pipeline}/stages/reorder`.
    - Preuves: backend/routes/api.php:99, frontend/src/app/(app)/pipelines/page.tsx:1, backend/tests/Feature/Deals/PipelineReorderTest.php:1
  - Filtres Kanban et formulaires Deals/Leads/Contacts: champs Owner/Team en noms (autocomplete/select) au lieu d’IDs.

- i18n
  - Corrections de clés manquantes (nav/teams/pipelines) et homogénéisation en cours.
  - À finaliser: déduplication stricte (un seul bloc `forms` par locale) + vérification JSON au build.

- Secteurs
  - Catalogue secteurs (lecture seule) + seeder. Endpoints: `GET /sectors`.
    - Preuves: backend/routes/api.php:164, backend/database/seeders/SectorsSeeder.php:1, backend/app/Http/Controllers/Api/V1/SectorController.php:1

## Sprint 9 — Configuration & Branding (livré / gelé)

## Sprint 12 — Client Portal & RGPD (livré / gelé)

- Phase A — Portal MVP (livré)
  - Migration DB: champs sur `contacts` (`portal_enabled`, `portal_last_login_at`, `consent_email`) et tables `portal_invites`, `portal_sessions`.
    - Fichier: backend/database/migrations/2025_11_06_090000_add_portal_fields_and_tables.php
  - Middleware `portal` pour authentifier les appels via en-tête `X-Portal-Token`.
    - Fichier: backend/app/Http/Middleware/PortalAuthenticate.php, alias déclaré dans bootstrap.
  - Endpoints d’auth portail:
    - `POST /api/v1/portal/auth/request` (génère un magic link token; en dev, renvoie le token si APP_DEBUG)
    - `GET /api/v1/portal/auth/login?token=...` (crée une session portail et renvoie `token` + contact) — throttle ajouté
    - `POST /api/v1/portal/auth/logout`
    - Contrôleur: backend/app/Http/Controllers/Api/V1/PortalAuthController.php
  - Endpoints portail (protégés `portal`):
    - `GET /api/v1/portal/me` (profil), `GET /api/v1/portal/quotes`, `GET /api/v1/portal/invoices`
    - Contrôleur: backend/app/Http/Controllers/Api/V1/PortalController.php
    - PDF binaire factures whitelisting dans ForceJsonResponse
  - Frontend portail:
    - Pages `/portal/login` (magic link) et `/portal` (dashboard) + listes `/portal/quotes` et `/portal/invoices`.
    - Détail facture `/portal/invoices/[id]` avec Stripe Payment Element
    - Hook `use-portal-auth` + utilitaire `portalFetch` (en-tête `X-Portal-Token`).
    - Fichiers: frontend/src/app/portal/login/page.tsx, frontend/src/app/portal/page.tsx, frontend/src/app/portal/quotes/page.tsx, frontend/src/app/portal/invoices/page.tsx, frontend/src/hooks/use-portal-auth.ts, frontend/src/lib/portal-api.ts
  - Actions Portail:
    - Devis: acceptation (`POST /portal/quotes/{id}/accept`), mise à jour UI (statut).
    - Factures: téléchargement PDF (`GET /portal/invoices/{id}/pdf`), création d'intention de paiement (`POST /portal/invoices/{id}/pay-intent`, Stripe si configuré, sinon stub), confirmation via Stripe.js côté front, synchronisation via webhook Stripe (PaymentService) côté back.

- Phase B — RGPD (livré)
  - Endpoints self-service: export (`GET /portal/rgpd/me/data`), rectification (`PATCH /portal/profile`), demande suppression (`POST /portal/rgpd/me/delete`).
  - Table `gdpr_requests` pour tracer les demandes (type/status/payload).
  - UI portail: page `/portal/rgpd` avec export JSON et demande de suppression.
  - Admin RGPD: liste, accept/reject, filtres `status` + search `q` (nom/email), affichage `contact_name`/`contact_email`.
  - Nav Admin: lien `RGPD` ajouté.

- À venir (Phase B — RGPD self-service)
  - Export de données (`/rgpd/me/data`), suppression (workflow d’anonymisation), rectification (`PATCH /rgpd/me`).
  - Traces/audit des demandes et validations admin.

- Backend — Phase 1 livrée
  - Migration branding (accounts): `logo_path`, `primary_color`, `secondary_color`, `pdf_footer_text`, `email_footer_text`.
    - Fichier: backend/database/migrations/2025_11_05_120000_add_branding_fields_to_accounts_table.php
  - Endpoints Settings (protégés par roles.manage):
    - GET `/api/v1/settings/account` — retourne branding + paramètres de base (locale/currency/timezone)
    - PATCH `/api/v1/settings/account` — met à jour les champs branding + base (validations couleur HEX, longueurs)
    - POST `/api/v1/settings/account/logo` — upload du logo (png/jpg/webp ≤ 2 Mo), storage public `branding/account_{id}/...`
    - Contrôleur: backend/app/Http/Controllers/Api/V1/SettingsController.php
    - Routes: backend/routes/api.php (préfixe `/settings`)

- Frontend — Phase 2 livrée (partielle)
  - Page `/admin/settings`: upload logo, champs couleurs et textes de footer, toasts, i18n.
    - Fichiers: frontend/src/app/(app)/admin/settings/page.tsx, frontend/src/hooks/use-account-settings.ts
  - Navigation: lien Admin Settings dans l’App Shell.
    - Fichier: frontend/src/components/app-shell.tsx
  - Thème: enregistrement des couleurs dans localStorage et application en CSS variables (`--brand-primary`, `--brand-secondary`) au chargement.
    - Fichier: frontend/src/app/providers.tsx
  - Application du thème aux actions principales (boutons): Contacts/Leads/Companies/Invoices/Quotes/Admin.
    - Exemples: `btn-brand` appliqué aux boutons New/Send/Export/Save sur plusieurs pages.

- Phase 3 — PDF Branding (livrée)
  - Templates PDF quotes/invoices incluent le logo account (si présent) et un pied de page configurable (`pdf_footer_text`).
    - Fichiers: backend/resources/views/pdf/quote.blade.php, backend/resources/views/pdf/invoice.blade.php
  - Service PDF passe désormais `account` et `logoUrl` aux vues pour le rendu.
    - Fichier: backend/app/Services/PdfService.php
  - À venir: utilisation progressive des variables de thème dans des composants clés de l’UI.

- Pack France — UI TVA i18n + navigation (livré)
  - Page TVA: libellés i18n (titres, colonnes, export, états) et affichage de la période.
    - Fichier: frontend/src/app/(app)/admin/france/tva/page.tsx, locales `en/fr/it` mises à jour.
  - Navigation Admin: entrées « France » et « TVA France » si `tax_pack=france`.
    - Fichier: frontend/src/components/app-shell.tsx

- Factur‑X — PDF/A‑3 (amélioration configurable)
  - Config `france.facturx.pdfa_enabled` (ENV: `FR_FACTURX_PDFA`) ajoutée. Si `true` et TCPDF présent, génération spécialisée avec annexe XML.
    - Fichiers: backend/app/Services/France/FacturxPdfService.php, backend/config/france.php
  - Note: chemin vers conformité PDF/A‑3 stricte. L’implémentation actuelle ajoute métadonnées de base et annotation de fichier.

### Checklist PDF/A‑3 stricte (recommandations)
- Métadonnées XMP conformes PDF/A‑3 (schémas Dublin Core / PDF/A) et identification du profil (part IEC 19005‑3).
- Objet Catalog avec entrée AF (Associated Files) référencée vers le fichier XML Factur‑X, AFRelationship="Alternative"/"Data".
- Police(s) intégrée(s) (embedding) et couleurs gérées via ICC OutputIntent (ex. sRGB).
- Aucune transparence non conforme ni actions/script; balisage structurel si requis.
- Validation via un validateur PDF/A (ex. veraPDF) sur un échantillon de documents.

Libs/approches possibles
- TCPDF avancé avec ajout manuel des entrées XMP/AF (code custom) — faisable mais délicat.
- Libs commerciales ou spécialisées PDF/A‑3 (ex. callas pdfToolbox, iText 7 pdfXFA/pdfa) — plus simple pour conformité stricte.

—

Points restants (clôture Sprint 5 — passe courte)
- i18n dedup: unifier les fichiers en.json/fr.json/it.json (un bloc `forms`, pas de doublons dans `tables`). Ajout d’un check de build qui échoue en cas de duplicat.
- Tests rapides supplémentaires:
  - RBAC admin: création/duplication/suppression rôle + sync permissions (403 attendu sans `roles.manage`).
  - Pipelines CRUD: create/update/delete (compléter le test de reorder).
  - Import CSV: cas d’erreur (mapping invalide, CSV vide).
- Docs: ajouts concis dans backend/README.md
  - Import CSV: colonnes `company_*` supportées et logique d’upsert.
  - Pipelines Admin: réordonnancement des stages.
  - RBAC Admin: endpoints et permissions requises.

Proposition Sprint 6 (licensing, on‑prem, sauvegardes)
- Licensing
  - Service de licence (clé locale JWT), middleware `license:active`, page Admin Licence (statut/activation/diagnostics).
- Installation on‑prem
  - Docker Compose (nginx + php-fpm + queue + scheduler; frontend build servi par nginx). `.env.example.onprem` + scripts `install.sh` et `/health` `/ready`.
  - MySQL externe privilégiée; service MySQL optionnel/documenté.
- Backups/Restaurations
  - Scripts `backup-db.sh`/`restore-db.sh` (mysqldump), `backup-storage.sh`/`restore-storage.sh` (tar.gz), rotation + chiffrement (age) + doc de reprise.

Prochaines actions
- Finaliser i18n (dedup + build check), pousser 2–3 tests Feature ciblés (RBAC/Pipelines/Import), et mettre à jour README (3 sections ci‑dessus). Ensuite, enclencher Sprint 6 (licensing/on‑prem/backups).

## Clôture Sprint 5 (i18n, tests, docs)

- i18n
  - Déduplication des clés en cours (objectif: un seul bloc `forms` par locale). Fallbacks runtime pour éviter les erreurs MISSING_MESSAGE.
  - À finaliser: check JSON au build pour refuser les clés dupliquées.

- Policies
  - Standardisation vers `$user->can()` sur Teams, Companies, Products, Taxes, Quotes, Invoices.

- Pipelines / Stages
  - CRUD admin + réordonnancement des étapes: `PATCH /api/v1/pipelines/{pipeline}/stages/reorder` + UI (↑/↓).
  - Test: `backend/tests/Feature/Deals/PipelineReorderTest.php`.

- Import Contacts ↔ Companies
  - Import CSV enrichi: mapping `company_*` (name, website, domain, sector, city, region, country), upsert Company puis liaison Contact→Company.
  - Test: `backend/tests/Feature/Contacts/ContactImportCompanyTest.php`.

- Quotes / Invoices
  - Filtres Owner (autocomplete) et Team (select). Quotes: synchro URL + bouton Clear.

- Commande utilitaire
  - `php artisan tenant:sync-roles --all` pour resynchroniser tous les comptes/équipes.

Critères de sortie Sprint 5
- Build front sans erreurs i18n; policies stables; pipelines reorder OK; import contact+company OK; filtres Quotes/Invoices fonctionnels.

## Préparation Sprint 6 (licensing, on‑prem, backups)

- Licensing
  - LicenseService (clé JWT locale), middleware de gating, page Admin Licence (saisie/statut).

- On‑prem
  - Docker Compose (backend/php-fpm, nginx, frontend build). DB MySQL existante privilégiée; service MySQL en option.
  - `.env.example.onprem`, `/health` & `/ready`, script `install.sh`.

- Sauvegardes / Restaurations
  - Scripts `backup-db.sh`/`restore-db.sh` (mysqldump), `backup-storage.sh`/`restore-storage.sh` (tar.gz), rotation et chiffrement optionnel.
  - Guide DR (test de restauration).

## Résumé
- Mise en place d’un CRUD Contacts/Leads avec tri/filtre/pagination harmonisés et scoping par équipe par défaut, avec levée via `all_teams` selon permissions.
- Solidification du module Companies: unicité de `domain` par compte (409 en cas de doublon), exposition `owner_id`/`team_id`, endpoints link/unlink Contacts↔Companies.
- Ajout d’une recherche globale minimale `/api/v1/search` (fallback DB, LIKE). 
- Documentation OpenAPI mise à jour et CI pour générer/commiter les docs + CI pour le rapport de tests.
- Suite de tests complète, rapport Markdown automatisé.

## Détails par fonctionnalités

### Deals / Kanban (BASE-PIPE-002)
- Schéma: `pipelines`, `stages(position)`, `deals(pipeline_id,stage_id,amount,currency,owner_id,team_id,company_id,contact_id,name,status,position,custom_json)` + index `stage_id`, `team_id`.
- Seed: `DefaultPipelineSeeder` crée un pipeline « Default » + 7 étapes (New→Lost) pour chaque compte.
- Endpoints:
  - `GET /api/v1/pipelines`, `GET /api/v1/pipelines/{id}/stages`
  - `GET /api/v1/deals` (filtres: `stage_id,owner_id,team_id,q,sort,pagination`)
  - `POST/PUT/DELETE /api/v1/deals`
  - `PATCH /api/v1/deals/{id}/move` (stage + ordre via `position`)
- RBAC/scoping: scope équipe par défaut, lever via `all_teams=true` si `deals.view_all`.
- Événements & audit: `deal.stage_changed` (broadcast), entrée `audit_logs`.

### Convert Lead → Contact + Deal (BASE-CONVERT-003)
- Endpoint idempotent: `POST /api/v1/leads/{id}/convert`.
- Déduplication par `custom_fields.email`/`custom_fields.phone` si présents; sinon création d’un contact minimal.
- Crée un Deal dans le pipeline par défaut (premier stage); met à jour le Lead (`converted_*`).
- Journalisation: action `lead.converted` dans `audit_logs`.

### Activities (BASE-ACT-001)
- Schéma: `activities(type{task,call,email},subject,due_at,done_at,owner_id,team_id,related_type,related_id,notes)` + index `related_*`, `due_at`.
- Endpoints: CRUD + `POST /activities/{id}/complete|uncomplete`.
- Job: `SendActivityReminder` (queue) pour rappels simples.
- RBAC/scoping: scope équipe par défaut, `activities.view_all` lève la restriction.

### Global Search (BASE-SEARCH-001)
- Fallback SQL enrichi pour `deals` (en plus de contacts/leads/companies).
- Intégration Meilisearch prévue (flag à venir); filtrage RBAC côté moteur à implémenter ultérieurement.

### Contacts et Leads — Listing + Tri/Filtre/Pagination
- Endpoints:
  - `GET /api/v1/contacts`
  - `GET /api/v1/leads`
- Paramètres communs:
  - `per_page`, `page`
  - `sort` multi‑champs: ex. `sort=-created_at,last_name` (Contacts) / `sort=-score,name` (Leads)
  - `q` (recherche simple; Contacts: prénom/nom/email/téléphone; Leads: name/source)
  - `owner_id`, `team_id`
  - `all_teams` (bool): lève le scoping d’équipe si l’utilisateur a la permission `*.view_all`
- Scoping “équipe” par défaut (BASE‑RBAC‑002):
  - Sans `team_id`, les listes sont restreintes à `user.team_id`.
  - `all_teams=true` est honoré uniquement si l’utilisateur possède `contacts.view_all` / `leads.view_all`.
- Implémentation:
  - Services: `ContactService::paginate($perPage, $filters)` et `LeadService::paginate(...)`
  - Controllers: lecture des query params et passage aux services

### Companies (BASE‑COMPANIES‑003)
- Modèle/Migration/Policy/Resource/Controller/Routes + endpoints link/unlink Contacts↔Companies.
- Unicité `domain` par compte:
  - Migration: index unique `unique(['account_id','domain'])` (nullable autorisé)
  - Service: 409 via `ApiException` sur create/update si doublon
- Exposition supplémentaires dans la ressource:
  - `owner_id`, `team_id`
- Paramètres index:
  - `per_page`, `sort`, `q` (name/domain/website), `owner_id`, `team_id`, `all_teams`
- Scoping d’équipe: identique à Contacts/Leads via `companies.view_all`
- Endpoints principaux:
  - `GET/POST /api/v1/companies`, `GET/PUT/DELETE /api/v1/companies/{id}`
  - `POST /api/v1/companies/{company}/contacts/{contact}` (link)
  - `DELETE /api/v1/companies/{company}/contacts/{contact}` (unlink)

### Recherche globale minimale (BASE‑SEARCH‑001)
- Endpoint: `GET /api/v1/search?q=...&types=contacts,leads,companies&limit=5[&all_teams=true]`
- Fallback DB (LIKE) sur champs principaux, tri simple: `created_at desc`.
- Scoping d’équipe appliqué pour Contacts/Leads (`*.view_all` + `all_teams=true` lève la restriction).
- Structure: `{ data: { contacts:[], leads:[], companies:[] } }`

## OpenAPI + CI
- Annotations mises à jour (params tri/filtre, `all_teams`, 409 Companies, endpoint /search).
- CI OpenAPI: `.github/workflows/openapi.yml` — génère et commit `storage/api-docs/api-docs.json` sur push.
- CI Rapport de tests: `.github/workflows/test-report.yml` — exécute `make test-report` et publie les artefacts `tests-report.md` et `tests-report-raw.txt`.

## Tests & Validation

### Sprint 12 — Validation & Tests

- Portail
  - Auth flow: request→login→me (test: PortalAuthFlowTest)
  - PDF binaire portail whitelisted (test: PortalInvoicePdfTest)
  - Sessions expirées 401 (test: PortalSessionExpiredTest)
  - Pay‑intent 422 si solde=0 (test: PortalPayIntent422Test)
  - Scoping strict des listes (invoices/quotes) par contact (test: PortalScopingTest)
- Stripe webhook
  - `payment_intent.succeeded` crédite la facture via PaymentService (vérifié manuellement; option d’ajouter un test d’intégration mocké)
- i18n portail
  - Clés EN/FR pour login, invoices, quotes, rgpd (fichiers: frontend/src/i18n/en.json, fr.json)

### QA Checklist (Sprint 12)

- Portail Auth
  - POST /portal/auth/request (mail en queue; fallback send en dev)
  - GET /portal/auth/login?token=… (throttle actif) → token et contact
  - GET /portal/me avec X-Portal-Token → 200; token expiré → 401
- Portail Invoices
  - Liste visibles = factures du contact uniquement; PDF binaire OK
  - Paiement Stripe: intent créé; Payment Element s’affiche; confirmPayment → toast succès/processing; liste refresh
- Portail Quotes
  - Liste visibles = devis du contact uniquement; Accept passe en “accepted”
- RGPD Admin
  - Filtre par status, recherche par nom/email, actions Accept/Reject avec toasts
- i18n
  - Pages portail affichent les libellés EN/FR (fallback OK)

## Sprints Gelés

- Sprint 9 — Configuration & Branding: livré; améliorations UI secondaires (thème sur écrans auth et listes “New”) reportées.
- Sprint 10 — Pack France: livré.
- Sprint 12 — Client Portal & RGPD: livré.

## Prochaines étapes (planification)

- Sprint 11 — AI Pack & Tech Hardening (à ouvrir quand prêt)
  - Observabilité, sécurité (PII/DLP), perfs (index, cache), résilience (retries/idempotence), rate limiting/quota, CI e2e/perf.
- Sprint 8 — Agents IA (à ouvrir après 11 ou en parallèle sous feature flag)
  - Assistants (chat/actions), scoring/leads, RAG, gouvernance (gates, audit), UX front.
- Résultats: 32 tests, 139 assertions, 0 échec (SQLite)
- Principaux tests ajoutés:
  - Contacts: `ContactSortFilterTest`, `ContactUpdateDestroyTest`, `ContactTeamScopeTest`
  - Leads: `LeadSortFilterTest`, `LeadApiTest`, `LeadTeamScopeTest`
  - Companies: `CompanyApiTest` (CRUD + link/unlink + filtres + 409 doublon de domain)
  - Search: `SearchApiTest` (scoping/tri/limit)

## Exécution locale
- Base SQLite:
  - `mkdir -p database && : > database/database.sqlite`
  - `DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite php artisan test`
- Rapport tests (Paratest si dispo):
  - `make test-report` ou `composer run test:report`
  - Produit `tests-report.md` et `tests-report-raw.txt`
- OpenAPI local: `php artisan l5-swagger:generate`

### Scheduler & Queue (Activities Reminders)
- CRON: exécuter le scheduler chaque minute sur le serveur
  - `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- Le scheduler enfile les rappels toutes les 5 min (fenêtre 60 min):
  - commande: `activities:reminders:enqueue --window=60`
- Queue Worker: en prod, préférer Supervisor/Horizon. Exemple Supervisor (queue "default"):
  - program: `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`
  - autostart=true, autorestart=true, numprocs=1
- Optionnel: pour environnements sans daemon, décommentez dans `app/Console/Kernel.php`:
  - `$schedule->command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();`

## Permissions
- Ajout: `deals.*`, `deals.view_all`, `activities.*`, `activities.view_all`, `companies.view_all` et exposition dans `/me` via `getAllPermissions()`.

## Points d’attention / Suites possibles
- UI: passer `all_teams=true` quand l’utilisateur veut lever le scoping (et possède la permission).
- Étendre la recherche (pondération, champs supplémentaires) si besoin.
- Ajouter éventuellement des index DB complémentaires selon la volumétrie (ex: index sur `owner_id`/`team_id` combinés).

---

## Sprint 3 — Devis & Catalogue — État (2025-10-17)

### Résumé
- Livré côté backend: catalogue Produits/Taxes (recherche/tri/pagination, inférence multi‑tenant), Devis (CRUD, numérotation, totaux, PDF stub), Approbation des remises (soumission/approbation/rejet avec permissions), Envoi email (avec valeurs par défaut et blocage tant que non approuvé) et liens publics sécurisés (HMAC + TTL) pour consultation/acceptation/refus.
- OpenAPI et tests Feature ajoutés pour couvrir Produits, Taxes et Devis (incl. PDF POST/GET, approval flow, endpoints publics).

### Détails livrés
- QI‑PROD‑001 — Produits & Taxes
  - Produits: recherche `q` (sku|name), tri `sort` (name|unit_price|active, `-` pour desc), pagination `per_page` (bornée 1–100), réponse paginée.
  - Taxes: filtre `active`, pagination `per_page` et réponse paginée.
  - Inférence multi‑tenant: `account_id`/`team_id`/`owner_id` déterminés depuis l’utilisateur authentifié (payload allégé côté front).
- QI‑QUOTE‑001 — Création Devis
  - Numérotation (`QuoteNumberingService`), recalcul totaux (`QuoteTotalsService`), PDF (stub Blade via `PdfService`).
  - Ressource `QuoteResource` enrichie: champs racine `subtotal/tax_total/total` + nœud `totals { subtotal,tax_total,total }` pour compatibilité UI.
- QI‑QUOTE‑002 — Approbation remises
  - Endpoints: `POST /quotes/{id}/submit_for_approval|approve|reject`.
  - Permission: `approve_discount` ajoutée aux rôles pertinents; statut `awaiting_approval` si remise totale > seuil (`config('quotes.discount_approval_threshold')`).
  - Journalisation: `quote.submitted_for_approval`, `quote.approved`, `quote.rejected`.
- QI‑QUOTE‑003 — Envoi + Lien public
  - `POST /quotes/{id}/send`: accepte `to,cc?,subject?,body?` avec valeurs par défaut si omises; blocage d’envoi si approbation requise non obtenue.
  - Alias GET pour PDF: `GET /quotes/{id}/pdf` (en plus de POST).
  - Endpoints publics: `GET /public/quotes/{token}`, `POST /public/quotes/{token}/accept|decline` avec token HMAC + TTL configurable (`config/quotes.php`).
  - Journalisation publique: `quote.viewed`, `quote.accepted`, `quote.declined`.

### OpenAPI & Tests
- OpenAPI: paramètres Produits (q, sort, per_page), Taxes (active, per_page), PDF GET, endpoints d’approbation et publics annotés.
- Tests Feature:
  - Produits: CRUD + recherche/tri + contrainte d’unicité SKU.
  - Taxes: CRUD + filtres + pagination.
  - Devis: création avec lignes, totaux, PDF (POST/GET), soumission approbation (seuil), envoi bloqué puis approuvé, endpoints publics (show/accept/decline).

### Preuves (fichiers)
- backend/routes/api.php:53, backend/routes/api.php:57–59, backend/routes/api.php:69–71
- backend/app/Http/Controllers/Api/V1/ProductController.php:33
- backend/app/Http/Controllers/Api/V1/TaxController.php:32, backend/app/Http/Controllers/Api/V1/TaxController.php:45–51
- backend/app/Http/Controllers/Api/V1/QuoteController.php:55, backend/app/Http/Controllers/Api/V1/QuoteController.php:147–159, backend/app/Http/Controllers/Api/V1/QuoteController.php:161–201, backend/app/Http/Controllers/Api/V1/QuoteController.php:204–337
- backend/app/Http/Controllers/Api/V1/PublicQuoteController.php:15–94
- backend/app/Http/Requests/StoreProductRequest.php:17, backend/app/Http/Requests/StoreTaxRequest.php:17, backend/app/Http/Requests/StoreQuoteRequest.php:17,33
- backend/app/Http/Resources/QuoteResource.php:25–29
- backend/app/Services/QuotePublicLinkService.php:1, backend/config/quotes.php:1
- backend/app/Actions/Tenant/SyncAccountRoles.php:71
- backend/tests/Feature/Products/ProductApiTest.php:1, backend/tests/Feature/Taxes/TaxApiTest.php:1, backend/tests/Feature/Quotes/QuoteApiTest.php:1

### Points restants / Suivi
- Vérifier l’UX d’envoi (modale dédiée) et i18n des libellés défauts (subject/body) côté front.
- Confirmer l’exposition des permissions (incl. `approve_discount`) dans `/me` pour piloter l’UI.
- Préparer une implémentation PDF finale (Dompdf/WKHTML) et tests d’intégration.

---

## Sprint 3 — Mise à jour (2025-10-17 PM)

### Livré depuis la dernière itération
- Backend
  - Index Devis: filtres/tri `q|owner_id|status|sort|per_page` (tri: `created_at|number|total`).
    - Fichier: backend/app/Http/Controllers/Api/V1/QuoteController.php:24
  - Lien public: `GET /api/v1/quotes/{id}/public-link` (HMAC + TTL), permission `quotes.send` requise.
    - Fichier: backend/app/Http/Controllers/Api/V1/QuoteController.php:208
  - Prévisualisation HTML sécurisée (auth + publique):
    - `GET /api/v1/quotes/{id}/preview` (auth) et `GET /api/v1/public/quotes/{token}/preview` (public)
    - Fichiers: backend/app/Http/Controllers/Api/V1/QuoteController.php:214, backend/app/Http/Controllers/Api/V1/PublicQuoteController.php:73
  - Middleware API: exceptions ajoutées pour les routes `*/preview` afin de retourner du HTML (et non JSON).
    - Fichier: backend/app/Http/Middleware/ForceJsonResponse.php:12
  - PDF: service mis à jour pour générer un PDF binaire avec Dompdf si disponible; fallback HTML sinon.
    - Fichier: backend/app/Services/PdfService.php:26
  - Seeders ciblés (env `SEED_*`) et commandes utilitaires:
    - Seeders: Taxes/Products/Quotes (idempotents)
      - backend/database/seeders/TaxesSeeder.php, ProductsSeeder.php, QuotesSeeder.php
    - Démo devis: `quotes:demo`
      - backend/app/Console/Commands/QuotesDemo.php:1
    - Régénération PDF: `quotes:pdf:regenerate`
      - backend/app/Console/Commands/QuotesRegeneratePdf.php:1
    - Permissions: `accounts:sync-roles`, `users:assign-role`
      - backend/app/Console/Commands/AccountsSyncRoles.php:1, UsersAssignRole.php:1

- Frontend
  - Détail devis: actions d’approbation (soumettre/approbuer/refuser) + désactivation de l’envoi tant que non approuvé.
    - Fichiers: frontend/src/app/(app)/quotes/[id]/page.tsx, frontend/src/hooks/use-quotes.ts
  - Boutons séparés: `Aperçu` (HTML public) et `Télécharger le PDF` (fichier storage public).
    - Fichier: frontend/src/app/(app)/quotes/[id]/page.tsx
  - Types enrichis (`approval`) et traductions FR/EN/IT complétées.
    - Fichiers: frontend/src/types/crm.ts, frontend/src/i18n/*.json

### Instructions d’exploitation
- PDF réel (recommandé): `composer require barryvdh/laravel-dompdf` puis `php artisan optimize:clear`.
- Régénérer tous les PDF existants: `php artisan quotes:pdf:regenerate [--account=...] [--team=...]`.
- Lien de stockage: `php artisan storage:link` (une seule fois). Les fichiers sont sous `storage/app/public/quotes/`.

### À faire / reste
- Front (liste devis): ajouter UI filtres/tri (`q/owner/status/sort`) pour exploiter les capacités backend.
- Front (envoi): remplacer les prompts par une modale (to/cc/subject/body) + validations.
- Back: étendre OpenAPI avec les nouveaux paramètres/index et endpoints (`public-link`, `preview`).
