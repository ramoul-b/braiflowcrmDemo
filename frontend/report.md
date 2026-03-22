# Rapport d’avancement – Frontend CRM

Date: 2025-10-21

## Objectifs du sprint
- Finaliser CRUD Contacts/Leads, ajouter Companies + liens Contacts↔Companies
- Étendre tri/filtre + scoping “équipe”
- Ajouter une recherche globale (MVP)
- CI front opérationnelle + typegen OpenAPI

## Réalisations
- Types/SDK
  - Génération OpenAPI via `openapi-typescript` et script `gen:api` (package.json)
  - Client typé `openapi-fetch` prêt (src/api/client.ts)
- Contacts
  - Tri multi‑champs (Shift+clic), persistance des filtres/tri dans l’URL, pagination stable
    - Fichier: src/app/(app)/contacts/page.tsx
  - Scoping équipe: sélecteur “My team / All” (option All visible selon permission), envoi de `team_id`
    - Fichier: src/app/(app)/contacts/page.tsx
  - UX doublons (409): affichage `errors.conflicts` + lien “View record”
    - Fichier: src/app/(app)/contacts/new/page.tsx
  - Validation téléphone E.164 unifiée (création/édition)
    - Fichiers: src/lib/validators.ts, pages Contacts new/edit
- Leads
  - Filtres/tri harmonisés + persistance URL, scoping équipe
    - Fichiers: src/app/(app)/leads/page.tsx, src/hooks/use-leads.ts
- Companies
  - CRUD: création/édition + validation domain/URL, mapping 409 “domain déjà pris”
    - Fichiers: src/app/(app)/companies/new/page.tsx, src/app/(app)/companies/[id]/edit/page.tsx, src/lib/validators.ts
  - Liaison Contacts↔Companies: link/unlink via endpoints pivot + affichage et “unlink” des contacts primaires (company_id)
    - Fichiers: src/hooks/use-companies.ts, src/app/(app)/companies/[id]/edit/page.tsx
  - Autocomplete pour Company côté Contact, et Contact côté Company
    - Fichiers: src/components/autocomplete.tsx; usages dans les pages new/edit
- Recherche globale (MVP)
  - Hook `useSearch` (GET /api/v1/search?q=&types=&limit=&all_teams=)
    - Fichier: src/hooks/use-search.ts
  - Palette ⌘K (GlobalSearch) avec sections Contacts/Leads/Companies et toggle “All teams”
    - Fichiers: src/components/global-search.tsx, src/app/layout.tsx
- CI / Typegen
  - Workflow GitHub Actions: typegen (artifact ou backend), typecheck, lint, build
    - Fichier: .github/workflows/frontend-ci.yml
  - Scripts: `typecheck`, build dépendant de `gen:api`
    - Fichier: package.json

## Points d’attention / Backend
- GET /api/v1/contacts: filtrage `company_id` recommandé (utilisé pour “Primary contacts” sur la page Company)
- OpenAPI: ajouter `company_id` dans Store/UpdateContact + documenter POST/DELETE link/unlink
- /api/v1/search: payload attendu { contacts:[], leads:[], companies:[] } + support `types`, `limit`, `all_teams`

## QA manuelle (suggestion)
- Contacts
  - Créer contact avec téléphone non E.164 → erreur client
  - Créer contact en doublon (email/phone) → modale 409 liste les conflits + lien “View record”
  - Jouer tri multi‑champs (Shift+clic) et vérifier persistance URL
  - Scope “My team/All” affecte la liste (team_id présent/omis)
- Leads
  - Vérifier filtres/tri/pagination + scope avec URL persistée
- Companies
  - Créer/éditer avec domain invalide → erreur champ
  - Créer avec domain existant → 409 affiché sur Domain
  - Link/Unlink contact via palette et liste “Primary contacts”
- Recherche globale
  - ⌘K → saisir “acme” → sections par type, ouvrir un résultat; toggler “All teams” si nécessaire

## Prochaines étapes
- Badges d’ordre (1,2,3…) pour multi‑tri (optionnel)
- Ajuster la condition d’affichage de “All teams” selon les permissions exactes exposées par /me
- Étendre la spec OpenAPI (company_id + link/unlink + content des réponses) pour un typage complet
- Tests exploratoires CORS/Sanctum en environnement d’intégration

## Fichiers clés (exemples de références)
- src/app/(app)/contacts/page.tsx:162, 183, 226
- src/app/(app)/leads/page.tsx:36, 194, 246
- src/app/(app)/contacts/new/page.tsx:214
- src/components/global-search.tsx:8, 54, 86
- .github/workflows/frontend-ci.yml:1

---

## Mise à jour — Sprint 4: Factures & Automations

### Synthèse
- Factures: liste, création/édition, fiche détaillée, envoi email, PDF (queue ou téléchargement direct si supporté), paiements et avoirs intégrés, tri/filtre OK.
- Devis → Facture: action disponible depuis un devis accepté (permissions respectées).
- Lien public devis: rendu 100% Front via `/public/quotes/[token]`.
- DS: dark mode cohérent, table virtualisée (TableVirtuoso), i18n FR/EN/IT complété.
- Workflows: listing, formulaire (create/edit), Run Test, switch actif, filtres (statut/type) et tri (nom/type).

### Livré (Front)
- Pages / Routes
  - `/invoices` (liste)
  - `/invoices/[id]` (détail facture avec actions: Send, Download PDF, Paiements, Avoirs)
  - `/public/quotes/[token]` (vue publique devis côté Front)
  - `/workflows` (liste), `/workflows/new` (création), `/workflows/[id]/edit` (édition)
- Composants / UI
  - InvoiceList: recherche `q`, filtres `status` et `owner_id`, tri `created_at|sequence_number|total_ttc` (préfixe `-` pour desc), virtualisation TableVirtuoso.
  - InvoiceForm (modal): création/édition avec mapping payload `{ currency, due_date?, lines[{ product_id?, description, qty, unit_price, tax_rate?, position? }] }`.
  - PaymentModal: ajout paiement (amount, method: cash/transfer/card, paid_at, notes) + suppression paiement depuis la fiche.
  - CreditNoteModal: création d’avoir + mise en file de la génération PDF.
  - InvoiceSendModal: modale d’envoi email (to/cc/subject/body) pour POST `/invoices/{id}/send`.
  - Workflows list: filtres (Active/Inactive, type), tri (name/trigger_type), switch Active, boutons Edit/Delete/Run Test (toast “Run Test OK”).
  - WorkflowForm: champs name, trigger_type (select), active (switch), conditions/actions (JSON) avec validation JSON basique.
  - Sidebar: ajout entrées “Invoices” et “Workflows”.
- Hooks (style RTK Query)
  - `useGetInvoicesQuery`, `useInvoice(refetch)`, `useCreateInvoiceMutation`, `useUpdateInvoiceMutation (PATCH)`, `useSendInvoiceMutation`.
  - Paiements: `useAddPaymentMutation`, `useDeletePaymentMutation`.
  - Avoirs: `useCreateCreditNoteMutation`, `generateCreditNotePdf`.
  - PDF factures: `generateInvoicePdf` (queue) + ouverture directe si endpoint GET binaire accessible.
  - Conversion: `convertQuoteToInvoice`.
  - Workflows: `useGetWorkflowsQuery`, `useWorkflow`, `useCreateWorkflowMutation`, `useUpdateWorkflowMutation`, `useDeleteWorkflowMutation`, `useRunTestWorkflowMutation`.
- Devis (fiche)
  - Bouton “Convertir en facture” (si status=accepted et permission `invoices.create`).
  - Boutons “Preview” et “Public link” alignés (Preview ouvre `/public/quotes/{token}`, Public link copie l’URL Front).
- i18n
  - Clés complètes FR/EN/IT: `billing.*`, `actions.*`, `forms.*` (dont dueDate/issueDate/items/method/reason), `quotes.convertToInvoice`, `nav.invoices`, `nav.workflows`.
- Correctifs
  - Hydration: remplacement Virtuoso par TableVirtuoso pour éviter `<div>` dans `<tbody>`.

### Reste à faire (Front Sprint 4)
- Factures
  - Téléchargement PDF “binaire” robuste: gérer fallback polling/URL storage si GET direct indisponible.
  - Gating UI selon permissions fines (`invoices.send`, `payments.*`, `credit_notes.*`).
  - (Option) Persister filtres/tri dans l’URL pour `/invoices`.
- Avoirs
  - Téléchargement immédiat du PDF après création si endpoint GET disponible (sinon queue + notification/polling).
- Automations v1 — Workflows
  - Persistance filtres/tri dans l’URL, et éventuel filtrage côté API si exposé.
  - Validations/schéma avancés pour conditions/actions (au‑delà du JSON basique).
  - Retour “Run Test” détaillé (logs, erreurs) si l’API l’expose.
- OpenAPI / Typage
  - Étendre la spec pour Paiements/Avoirs/Workflows côté back puis régénérer les types (script `gen:api`).

### Fichiers clés (Sprint 4)
- Liste factures: `src/components/invoice-list.tsx:1`
- Fiche facture: `src/app/(app)/invoices/[id]/page.tsx:1`
- Modales: `src/components/payment-modal.tsx:1`, `src/components/credit-note-modal.tsx:1`, `src/components/invoice-send-modal.tsx:1`, `src/components/invoice-form.tsx:1`
- Hooks: `src/hooks/use-invoices.ts:1`
- Public quotes: `src/app/public/quotes/[token]/page.tsx:1`
- Sidebar: `src/components/app-shell.tsx:1`
- i18n: `src/i18n/fr.json:1`, `src/i18n/en.json:1`, `src/i18n/it.json:1`

---

## Clôture — Sprint 4 (Front + Back, final)

### Livré côté Backend
- PDF factures: `GET /api/v1/invoices/{id}/pdf` (binaire inline ou `?download=1`) + fallback JSON; `POST` exige `invoices.export`.
- PDF devis et avoirs: support du binaire (Accept: application/pdf) + fallback JSON.
- RBAC fin:
  - Envoi facture: `invoices.send`.
  - Paiements: `payments.create` / `payments.delete`.
  - Avoirs: `credit_notes.create` / `credit_notes.export`.
- Workflows:
  - `GET /api/v1/workflows/{id}/logs` (paginé).
  - `POST /api/v1/workflows/{id}/run-test`: réponse enrichie (candidates, statuses, logs/id).
- OpenAPI régénéré: `backend/storage/api-docs/api-docs.json:1`.

### Livré côté Front (compléments)
- Factures: téléchargement PDF binaire + fallback (queue + polling), gating par `invoices.export`.
- Avoirs: ouverture PDF binaire après création + fallback queue/polling.
- Gating UI affiné: `invoices.send`, `payments.*`, `credit_notes.*`, `workflows.*` respectés dans la liste et les fiches.
- Workflows: bouton “Logs” (vers edit#logs) + panneau “Recent logs”; “Run Test” affiche le résumé (candidats/statuts).
- Persistance filtres/tri: `/invoices` (OK) et `/workflows` (OK via URL state).
- Types OpenAPI régénérés (`npm run gen:api`).

### QA rapide (checklist)
- Téléchargement PDF facture/devis/avoir: binaire OK; fallback → queue + ouverture après génération.
- Actions masquées selon permissions (Send/Payments/CreditNote/Workflows).
- Workflows: “Run Test” retourne un résumé cohérent + logs visibles.

### Backlog post‑sprint (suivi)
- Workflows: validations/schéma avancés pour conditions/actions (au‑delà du JSON basique).
- API Workflows (option): filtres serveur (statut/type) pour pagination et tri côté back.

---

## Plan — Sprint 5

### 1) Portail client + Paiements (priorité)
- Back
  - Public invoices: `GET /api/v1/public/invoices/{token}` + `.../pdf` (livré partiel: show/pdf).
  - Lien public facture: `GET /api/v1/invoices/{id}/public-link` (livré).
  - Intent de paiement (Stripe ou stub): `POST /api/v1/public/invoices/{token}/pay-intent` (livré) + webhook succès (Stripe) (livré).
- Front
  - Page `/public/invoices/[token]`: fiche, “Download PDF”, “Pay now” (Stripe test) (livré).
  - Modale envoi facture: surface lien public (copie/aperçu) (à implémenter).

### 2) Reminders V2 (Workflows + Templates)
- Back: modèles d’email, sélection template par workflow, logs enrichis.
- Front: CRUD templates, intégration dans WorkflowForm, panneau logs filtrable.

### 3) Paiements — Listing/Édition/Export
- Back: `GET /payments` (filtres), `PATCH /payments/{id}`, export CSV.
- Front: page `/payments` (liste, édition inline), export CSV.

### 4) Administration RBAC
- Back: endpoints rôles/permissions + assignations.
- Front: page “Roles & Permissions”.

### 5) Reporting de base
- Back: `GET /reports/ar-aging`, `GET /reports/revenue?range` (livré). RBAC: `reports.view` (+ `reports.view_all` pour `all_teams=1`).
- Front: dashboard cartes + mini-charts (sparkline revenu + barres A/R) (livré).

### 6) PDF durcissement
### Mises à jour Sprint 5 (aujourd’hui)
- Italie (Back)
  - Champs IT Company/Contact (P.IVA/CF/PEC/SDI/régime/split/reverse/bollo) + validations basiques.
  - FPA XML: POST/GET `/it/fpa/invoices/{id}/xml` (GET auto‑génère), XML enrichi (cessionario/committente, DatiBollo, récap TVA par taux), validation XSD optionnelle.
  - SDI: `/send`, `/status`, webhook `/webhooks/sdi` (HMAC optionnel + idempotence).
 - Middleware: exceptions XML/PDF (invoices/quotes/credit-notes/public).
- Italie (Front)
  - Détail facture: actions Generate/Download/Validate XML + Send/Status SDI + Retry SDI; badge Validation (OK/Check + erreurs).
  - Liste factures: colonne FPA/SDI (badges par ligne), rendu 60vh, fallbacks.
  - Forms Company/Contact: champs IT saisis et envoyés.
- Back: moteur PDF final + stockage unifié/public; temps max et file d’attente.
- Front: simplifier fallback et messages d’état.
 - Reporting (Front): widgets dashboard `/` (Revenue 6 derniers mois + A/R Aging + Revenue by Owner/Team empilé avec légende et toggle); clic barre → drill‑down; hooks `use-reports` (`useRevenueBreakdown`, `useRevenueDrilldown`).
 - Reporting (Back): endpoints `/api/v1/reports/ar-aging`, `/api/v1/reports/revenue`, `/api/v1/reports/revenue-breakdown`, `/api/v1/reports/revenue-drilldown`, export CSV `/api/v1/reports/export` (RBAC `reports.view`, scoping équipe `reports.view_all`). Cache 5 min avec invalidation.

---

## Clôture — Sprint 5 (Front + Back, final)

### Livré côté Backend
- Pack Italie: FatturaPA (XML + status), SDI (send/status/webhook HMAC), champs légaux IT.
- Portail client (partiel): factures publiques (show/pdf), intent de paiement.
- Reporting de base: `/reports/ar-aging`, `/reports/revenue` (+ `reports.view` / `reports.view_all`).

### Livré côté Front
- Public invoices: `/public/invoices/[token]` (PDF, Pay now test).
- Factures: actions FPA/SDI complètes, badges liste.
- Dashboard reporting: sparkline revenus + barres A/R, toggle “All teams”.

### Backlog post‑sprint
- FPA: conformité XSD/codifiche (RF/TD/Natura), adresses complètes; tests dédiés.
- SDI: retries + journal “esiti” enrichi.
- OpenAPI/SDK: regénération côté CI + typegen front (à synchroniser).
