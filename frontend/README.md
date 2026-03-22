# Italy CRM — Frontend

Next.js App Router frontend for the Italy CRM workspace. It consumes the Laravel API (`/api/v1`) with Sanctum sessions.

## Prérequis
- Node.js 18+
- API back-end disponible sur `http://localhost:8000` (Laravel Sail ou `php artisan serve`)

Créez votre fichier d'environnement :

```bash
cp .env.example .env.local
```

## Scripts utiles
- `npm run dev` — lance le serveur de développement sur `http://localhost:3000`.
- `npm run build` — build production.
- `npm run start` — démarre le build.
- `npm run lint` — lint TypeScript/React.

## Flots déjà câblés
- **Login** : formulaire `/login` (email + password) → session Sanctum.
- **Forgot password** : `/forgot-password` envoie le mail via `/api/v1/auth/forgot-password`.
- **Reset password** : `/reset-password?token=...&email=...` poste vers `/api/v1/auth/reset-password` puis redirige vers le login.
- **Dashboard protégé** : `/` affiche user/account/roles/permissions + un aperçu contacts/leads.
- **Contacts & Leads** : `/contacts` et `/leads` listent les données API et introduisent les placeholders (forms/kanban à venir).
- Top navigation avec rafraîchissement de session et logout branchés sur l'API.

## À suivre
- Layout protégé pour les modules Contacts/Leads.
- Intégration design system (Sprint 2).
- Toasts/notifications et feedbacks globaux.
