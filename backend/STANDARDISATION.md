# Standardisation Backend

Ce document centralise les conventions backend du projet afin de fournir une reference unique pour les developpements Laravel.

## 1. Perimetre

- Stack: Laravel 12, API REST, architecture multi-tenant.
- Source de verite fonctionnelle: routes API, policies, tests Feature, OpenAPI.
- Les conventions de ce document completent [README.md](/Users/macbookpro/Sites/Italy/CRM/backend/README.md) et [rapport.md](/Users/macbookpro/Sites/Italy/CRM/backend/rapport.md).

## 2. Organisation du code

- `app/Http/Controllers/Api/V1/*`: expose les endpoints HTTP.
- `app/Http/Requests/*`: porte la validation d'entree et l'autorisation locale a la requete si necessaire.
- `app/Http/Resources/*`: normalise les payloads de sortie.
- `app/Services/*`: contient la logique metier reutilisable.
- `app/Policies/*`: centralise les regles d'autorisation.
- `app/Models/*`: modele Eloquent et scopes de donnees.
- `tests/Feature/*`: couverture des comportements API et des regressions fonctionnelles.

Regle: le controleur orchestre. Il ne doit pas concentrer la logique metier lourde si celle-ci peut etre deplacee dans un service, une policy, une request ou une resource.

## 3. Conventions API

- Prefixe standard: `/api/v1`.
- Reponses par defaut en JSON.
- Les exceptions non-JSON doivent rester explicites et justifiees, via le middleware [ForceJsonResponse.php](/Users/macbookpro/Sites/Italy/CRM/backend/app/Http/Middleware/ForceJsonResponse.php).
- Les endpoints doivent rester coherents sur:
  - pagination
  - filtres
  - tri
  - statuts HTTP
  - format des erreurs

Regles de base:

- `GET`: lecture
- `POST`: creation ou action metier explicite
- `PUT` ou `PATCH`: mise a jour selon la semantique deja en place sur la ressource
- `DELETE`: suppression

## 4. Multi-tenant et scoping

- Toute donnee metier doit etre scopee au minimum par `account_id`.
- Le scoping par equipe (`team_id`) est la norme operationnelle des ressources collaboratives.
- L'integration Spatie Permissions est adaptee au projet pour etre account-aware, afin d'aligner les permissions avec le contexte multi-tenant.
- Le comportement par defaut est scope a l'equipe courante; les elevations de scope doivent etre explicites et protegees par permission.

Regles:

- Ne jamais retourner de donnees cross-account.
- Ne lever le scope equipe que via une permission dediee, par exemple `*.view_all`.
- Toute nouvelle ressource metier doit definir clairement son `account_id` et, si applicable, son `team_id`.

## 5. RBAC et autorisation

- Standard d'autorisation: policies Laravel + permissions Spatie.
- Convention projet: standardisation vers `$user->can()` quand cela permet de garder une autorisation lisible et coherente.
- Les verifications d'acces doivent etre centralisees dans:
  - les policies
  - le middleware de permission
  - les Form Requests lorsque pertinent

Regles:

- Ne pas disperser des conditions d'autorisation ad hoc dans plusieurs couches sans raison.
- Toute route protegee doit avoir une regle d'acces identifiable et testee.
- Toute nouvelle permission doit etre synchronisee via les commandes de sync des roles/permissions existantes.

## 6. Validation et payloads

- Toute entree API doit etre validee via une Form Request ou une validation locale clairement delimitee.
- Les payloads de sortie doivent passer par des Resources quand la reponse represente une ressource metier.
- Les formats mixtes JSON/multipart sont acceptables uniquement si le cas d'usage l'exige clairement, comme l'import.

Regles:

- Eviter les structures de reponse implicites ou variables pour un meme endpoint.
- Conserver des noms de champs stables entre backend, OpenAPI et frontend.
- Toute evolution de contrat doit etre refletee dans OpenAPI et les tests.

## 7. Services et logique metier

- Les calculs, transformations et traitements metier non triviaux doivent vivre dans `app/Services`.
- Les services doivent etre orientes use case et non devenir des classes fourre-tout.
- Les traitements asynchrones doivent passer par Jobs/Queues lorsque le cout ou la latence le justifie.

Regles:

- Un service doit avoir une responsabilite claire.
- Les effets de bord importants doivent etre testables.
- Les actions sensibles doivent produire un comportement deterministe et observable.

## 8. Documentation de contrat

- OpenAPI fait partie du standard de livraison.
- Generation actuelle: `composer run openapi:generate`.
- Fichier genere: `storage/api-docs/api-docs.json`.
- Le projet utilise `darkaonline/l5-swagger` avec scan des annotations dans `backend/app`.

Regles:

- Tout nouvel endpoint ou changement de contrat doit mettre a jour la spec OpenAPI.
- La documentation ne remplace pas les tests; elle les complete.

### Organisation reelle des annotations

Le projet n'utilise pas aujourd'hui un modele 100% uniforme. Le pattern reel est le suivant:

- Les `@OA\Tag` sont declares au niveau classe dans les controleurs API.
- Les operations `@OA\Get`, `@OA\Post`, `@OA\Put`, `@OA\Patch`, `@OA\Delete` sont majoritairement annotees au niveau methode dans les controleurs.
- Les parametres simples sont generalement documentes inline avec `@OA\Parameter`.
- Les reponses sont parfois documentees minimalement avec `@OA\Response`, et parfois plus precisement avec `@OA\JsonContent`.
- Une partie des schemas reutilisables est declaree dans les Form Requests via `@OA\Schema`.
- Certains endpoints referencent ces schemas avec `@OA\RequestBody(... ref="#/components/schemas/...")`.
- D'autres endpoints documentent les bodies inline directement dans le controleur.
- Des exemples existent deja dans plusieurs `@OA\Property(example=...)`, surtout cote Form Requests, mais ils ne sont pas encore systematiques sur tous les endpoints.
- Tous les endpoints existants ne sont pas encore annnotes de maniere exhaustive.

### Standard cible a appliquer desormais

Pour rester compatible avec l'existant tout en standardisant progressivement:

- Toute nouvelle route API doit etre annotee au niveau de la methode de controleur.
- Toute methode exposee publiquement par l'API doit contenir au minimum:
  - l'operation OpenAPI correspondante
  - le `path`
  - le `tag`
  - la `security` si la route est protegee
  - les `@OA\Parameter` utiles
  - au moins une `@OA\Response`
- Lorsqu'une requete possede un payload non trivial, preferer un schema reutilisable dans une Form Request via `@OA\Schema`, puis le referencer avec `@OA\RequestBody`.
- Lorsqu'une reponse est metierement importante ou non triviale, preferer `@OA\JsonContent` plutot qu'une simple description textuelle.
- Les exemples sont obligatoires pour tout nouveau schema de request significatif via `@OA\Property(example=...)`.
- Les exemples de reponse sont recommandes pour les endpoints complexes, publics, financiers, ou comportant des cas d'erreur metier.

### Regles de migration progressive

- Ne pas bloquer une maintenance mineure uniquement pour absence de refonte complete Swagger sur tout un controleur legacy.
- En revanche, toute creation d'endpoint ou modification de contrat sur un endpoint existant doit amener sa documentation OpenAPI au niveau du standard cible.
- Lorsqu'un controleur est touche de maniere significative, profiter du changement pour harmoniser ses annotations existantes.

## 9. Tests

- Standard minimal: test Feature pour tout endpoint, permission ou workflow metier sensible.
- Priorite de couverture:
  - scoping multi-tenant
  - RBAC
  - validation
  - cas nominal
  - cas de regression connus

Commande de reference:

```bash
php artisan test
```

Regles:

- Toute correction de bug doit idealement ajouter un test de non-regression.
- Toute nouvelle permission ou variation de scope doit etre testee explicitement.

## 10. Nommage et lisibilite

- Suivre le nommage Laravel deja en place dans le projet.
- Utiliser des noms de classes orientes domaine: `QuoteService`, `InvoiceController`, `ContactPolicy`.
- Preferer des methodes courtes avec intention explicite.

Regles:

- Eviter les abreviations metier non documentees.
- Eviter de dupliquer la meme logique dans plusieurs controleurs.
- Ajouter un commentaire uniquement si le code n'est pas auto-explicatif.

## 11. Checklist pour toute nouvelle fonctionnalite backend

- Definir route(s) sous `/api/v1`.
- Definir la validation d'entree.
- Definir le scoping `account_id` et `team_id`.
- Definir la policy et/ou la permission.
- Encapsuler la logique metier non triviale dans un service.
- Normaliser la reponse via une Resource si necessaire.
- Ajouter ou mettre a jour les tests Feature.
- Mettre a jour OpenAPI.
- Mettre a jour la documentation si le comportement est exploitable par d'autres equipes.

## 12. Reference operationnelle

En cas de doute, l'ordre de priorite est:

1. Tests Feature existants
2. Policies et middleware d'autorisation
3. Contrat OpenAPI
4. Ce document
5. Notes complementaires dans `backend/README.md` et `backend/rapport.md`
