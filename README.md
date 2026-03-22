# BraiFlow CRM - Full Stack Application

> **Project Overview**  
> This repository contains the complete source code for **BraiFlow CRM**, a multi-tenant CRM and sales operations platform featuring a Next.js frontend and a Laravel backend.

---

## Project Structure (Monorepo)
This project is organized as a monorepo to keep product, frontend, backend, and ops concerns aligned:

- `frontend/`: Next.js 15 application (App Router) for CRM, admin, auth, and portal experiences.
- `backend/`: Laravel 12 REST API with multi-tenant business logic, RBAC, workflows, documents, and integrations.
- `ops/`: deployment and backup/restore scripts.
- `ROADMAP.md`: product direction and implementation milestones.
- `backend/storage/api-docs/`: generated OpenAPI documentation.

---

## Key Features & AI Integration
- Multi-tenant CRM architecture with account, team, role, and permission scoping.
- Contacts, companies, leads, deals, pipelines, activities, quotes, invoices, payments, and credit notes.
- Admin modules for RBAC, audit, sessions, webhooks, metrics, usage, and settings/branding.
- Customer portal for invoices, quotes, profile, and GDPR requests.
- Workflow engine and AI/agent modules with approval flows and quota/feature gating.
- Country packs for France and Italy, including VAT/FatturaPA/Factur-X related capabilities.
- Branding, PDF generation, email templates, and document export flows.

---

## Technical Stack
### Backend (Laravel)
- Framework: Laravel 12, PHP 8.2+.
- Architecture: service-oriented with dedicated controllers, policies, resources, actions, and domain services.
- Auth & Security: Laravel Sanctum, Spatie Laravel Permission with team-aware RBAC, policy-based authorization.
- Database: MySQL-compatible schema with account/team scoping and modular migrations.
- Documents & API: Dompdf/TCPDF support, L5 Swagger/OpenAPI generation.

### Frontend (Next.js / React)
- Framework: Next.js 15, React 19, TypeScript.
- State & Data: custom hooks over shared API client/context-based auth.
- UI/UX: Tailwind CSS v4, custom components, Next Intl for localization.
- API typing: generated TypeScript types from backend OpenAPI spec.

---

## Architectural Decisions
*This repository is structured as a production-oriented monorepo. The main design principles are:*

1. **Separation of Concerns**: frontend presentation, backend business logic, and ops/deployment scripts are clearly separated.
2. **Multi-Tenant by Default**: account and team scoping are embedded across permissions, resources, imports, and workflow execution.
3. **Feature Extensibility**: workflows, AI modules, country packs, branding, and portal features are isolated enough to evolve independently.
4. **Operational Pragmatism**: release-based deployments, shared storage, generated API docs, and backup/restore scripts are included in-repo.
5. **Clean Delivery Workflow**: backend tests, frontend lint/type generation, and API schema generation are part of the normal development cycle.

---

## How to Run (Local Setup)
### Prerequisites
- PHP 8.2+
- Composer 2+
- Node.js 18+
- npm
- MySQL or compatible database

### Backend
1. `cd backend`
2. `composer install`
3. `cp .env.example .env`
4. Configure database, mail, app URL, and storage settings
5. `php artisan key:generate`
6. `php artisan migrate`
7. `php artisan serve`

Optional:
- `php artisan storage:link`
- `composer run openapi:generate`
- `php artisan test`

### Frontend
1. `cd frontend`
2. `npm install`
3. Create `.env.local`
4. Set `NEXT_PUBLIC_API_URL` to your backend URL
5. `npm run dev`

Optional:
- `npm run gen:api`
- `npm run lint`
- `npm run typecheck`

---

## Developer Notes
- Backend API routes live under `backend/routes/api.php` and related auth route files.
- Frontend authenticated flows are under `frontend/src/app/(app)` and auth flows under `frontend/src/app/(auth)`.
- Company/contact imports currently use CSV flows; Excel files should be converted to CSV UTF-8 before import.
- Shared release deployments should preserve `storage` across releases.

---

## Security Note
Sensitive information such as API keys, SMTP credentials, database access, and production secrets must be provided through environment variables. Check `.env.example` or local environment conventions before running the project.

---

## Contact
**Badr Ramoul**  
- [Website](https://badr.ramoul.me/)  
- badr.ramoul@gmail.com
