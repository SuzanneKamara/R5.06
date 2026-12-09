# Guide de création d'un nouveau controller Symfony API

Ce document te sert de référence pour créer un nouveau controller en suivant la structure observée dans `UserController.php`.

## 1. Objectif d'un controller

Un controller Symfony a pour rôle de :

- recevoir une requête HTTP,
- vérifier les droits d'accès,
- appeler les services métier,
- manipuler les entités / repository / manager,
- retourner une réponse JSON ou une redirection.

En API, le controller est généralement un point d'entrée qui ne contient pas toute la logique métier, mais orchestre les appels de services.

---

## 2. Structure standard

Voici la structure typique d'un controller API Symfony :

```php
<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\SomeRepository;
use App\Service\SomeService;
use App\Resolver\SomeResolver;
use App\Trait\ParseMultipartTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api', format: 'json')]
class MyController extends AbstractController
{
    use ApiJsonResponderTrait;
    use ParseMultipartTrait;

    public function __construct(
        private SomeResolver $someResolver,
        private SomeRepository $someRepository,
        private SomeService $someService,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/my-resource', name: 'api.my_resource.index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(#[CurrentUser] User $currentUser): JsonResponse
    {
        // logique
        return $this->json(['ok' => true], 200);
    }
}
```

---

## 3. Les éléments essentiels

### 3.1 Namespace

```php
namespace App\Controller\Api;
```

Cette convention permet de regrouper les contrôleurs API dans un même espace de noms.

### 3.2 Imports

Toujours importer les classes nécessaires :

- entités
- repository
- services
- résolveurs
- traits
- classes HTTP
- attributs Symfony (`Route`, `IsGranted`, `CurrentUser`)

### 3.3 Classe héritant de `AbstractController`

```php
class MyController extends AbstractController
```

Cela donne accès à des méthodes utiles comme :

- `json()`
- `redirectToRoute()`
- `createForm()`
- `addFlash()`
- `generateUrl()`

### 3.4 Les traits

Dans l'exemple, on voit :

```php
use ApiJsonResponderTrait;
use ParseMultipartTrait;
```

Les traits servent à factoriser le code réutilisable.

Exemples :

- `ApiJsonResponderTrait` : pour standardiser les réponses JSON et les erreurs,
- `ParseMultipartTrait` : pour traiter les uploads de fichiers avec `multipart/form-data`.

---

## 4. Injection de dépendances

Toujours injecter les services via le constructeur :

```php
public function __construct(
    private SomeResolver $someResolver,
    private SomeRepository $someRepository,
    private SomeService $someService,
    private EntityManagerInterface $entityManager,
) {
}
```

Pourquoi ?

- code plus propre,
- plus facile à tester,
- Symfony injecte automatiquement les dépendances.

---

## 5. Déclarer les routes

Les routes se placent au-dessus de la méthode avec les attributs Symfony :

```php
#[Route('/users/{id}', name: 'api.users.show', methods: ['GET'], requirements: ['id' => '\\d+'])]
#[IsGranted('ROLE_USER')]
public function show(int $id, #[CurrentUser] User $currentUser): JsonResponse
```

### Bonnes conventions

- utiliser un préfixe cohérent : `/api`, puis `/users`, `/posts`, `/comments`, etc.
- donner des noms clairs : `api.users.show`, `api.posts.create`
- préciser les méthodes HTTP : `GET`, `POST`, `PUT`, `PATCH`, `DELETE`
- utiliser des requirements quand une route attend un entier :

```php
requirements: ['id' => '\d+']
```

---

## 6. Vérification des droits

Le contrôleur vérifie les permissions avec :

```php
#[IsGranted('ROLE_USER')]
```

ou dans le code :

```php
if ($currentUser->getId() !== $id) {
    return $this->errorJson('Vous ne pouvez modifier que votre propre profil', 403);
}
```

### Règle de base

- si l’action concerne un utilisateur authentifié : vérifier `ROLE_USER`
- si l’action concerne un objet spécifique : vérifier que l’utilisateur courant a le droit de l’éditer
- ne pas faire confiance au paramètre `id` seul

---

## 7. Structure d'une méthode API standard

Voici le schéma à suivre pour la majorité des endpoints :

```php
#[Route('/resource/{id}', name: 'api.resource.show', methods: ['GET'], requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_USER')]
public function show(int $id, #[CurrentUser] User $currentUser): JsonResponse
{
    $entity = $this->someResolver->findVisibleById($id);

    if ($entity === null) {
        return $this->errorJson('Ressource non trouvée', 404);
    }

    // logique métier

    return $this->json([
        'resource' => [
            'id' => $entity->getId(),
            'name' => $entity->getName(),
        ],
    ], 200);
}
```

### Étapes standard

1. récupérer l’ID ou le paramètre HTTP,
2. trouver la ressource,
3. vérifier si elle existe,
4. vérifier les droits,
5. appeler le service,
6. formater le retour,
7. renvoyer `JsonResponse`.

---

## 8. Gestion des réponses JSON

### Réponse de succès

```php
return $this->json([
    'user' => [
        'id' => $user->getId(),
        'username' => $user->getUsername(),
    ],
], 200);
```

### Réponse d’erreur

```php
return $this->errorJson('Utilisateur non trouvé', 404);
```

Le but est d’avoir une réponse uniforme dans l’API.

---

## 9. Gestion des erreurs métier

Quand une opération peut échouer, utilise `try/catch` :

```php
try {
    $this->followService->follow($currentUser, $targetUser);
} catch (\RuntimeException $e) {
    return $this->errorJson($e->getMessage(), 400);
}
```

Cela permet de :

- capturer les erreurs métier,
- ne pas exposer de stack trace,
- renvoyer un message propre au client.

---

## 10. Traitement des requêtes JSON et multipart

### JSON

```php
$data = json_decode($request->getContent(), true) ?? [];
```

### Multipart / upload de fichiers

```php
if (str_starts_with($contentType, 'multipart/form-data')) {
    $this->parseMultipartRequest($request);
    $data = $request->request->all();
} else {
    $data = json_decode($request->getContent(), true) ?? [];
}

$profilePicture = $request->files->get('profilePicture');
$bannerPicture = $request->files->get('bannerPicture');
```

Cela permet de supporter :

- des body JSON classiques,
- ou des formulaires multipart avec fichiers.

---

## 11. Règles de nommage des méthodes

Utilise des verbes clairs et cohérents selon l’action :

- `show()` : lire un élément
- `search()` : recherche
- `index()` : liste
- `create()` : créer
- `update()` : modifier
- `delete()` : supprimer
- `follow()` / `unfollow()`
- `block()` / `unblock()`

Exemples :

```php
public function show()
public function create()
public function update()
public function listBlocked()
public function search()
```

---

## 12. Règles de formatage de réponse

Pour éviter les incohérences, garde un format stable :

```php
return $this->json([
    'users' => $formattedUsers,
], 200);
```

ou :

```php
return $this->json([
    'resource' => [...],
    'message' => 'Opération réussie',
], 201);
```

### Bonnes pratiques

- toujours renvoyer un objet JSON clair
- utiliser des clés explicites (snake_case ou camelCase selon ton standard)
- être cohérent dans tout le projet
- garder les messages utilisateur lisibles

---

## 13. Exemple de nouveau controller

Voici un squelette utilisable pour créer un nouveau controller API.

```php
<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\PostRepository;
use App\Service\PostService;
use App\Resolver\MediaUrlResolver;
use App\Trait\ParseMultipartTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api', format: 'json')]
class PostController extends AbstractController
{
    use ApiJsonResponderTrait;
    use ParseMultipartTrait;

    public function __construct(
        private PostRepository $postRepository,
        private PostService $postService,
        private MediaUrlResolver $mediaUrlResolver,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/posts/{id}', name: 'api.posts.show', methods: ['GET'], requirements: ['id' => '\\d+'])]
    #[IsGranted('ROLE_USER')]
    public function show(int $id, #[CurrentUser] User $currentUser): JsonResponse
    {
        $post = $this->postRepository->find($id);

        if ($post === null) {
            return $this->errorJson('Publication non trouvée', 404);
        }

        return $this->json([
            'post' => [
                'id' => $post->getId(),
                'content' => $post->getContent(),
                'createdAt' => $post->getCreatedAt()->format('c'),
            ],
        ], 200);
    }

    #[Route('/posts', name: 'api.posts.create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request, #[CurrentUser] User $currentUser): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        try {
            $post = $this->postService->createPost($currentUser, $data);

            return $this->json([
                'post' => [
                    'id' => $post->getId(),
                    'content' => $post->getContent(),
                ],
                'message' => 'Publication créée avec succès',
            ], 201);
        } catch (\Exception $e) {
            return $this->errorJson($e->getMessage(), 400);
        }
    }
}
```

---

## 14. Checklist rapide avant de terminer un controller

Avant de valider un nouveau controller, vérifie :

- [ ] la route est bien déclarée avec `#[Route]`
- [ ] le nom de route est explicite
- [ ] les méthodes HTTP sont correctes
- [ ] les droits sont vérifiés avec `#[IsGranted]`
- [ ] l’utilisateur courant est contrôlé si nécessaire
- [ ] la ressource existe avant lecture/modification
- [ ] les erreurs sont renvoyées via `errorJson()`
- [ ] la réponse JSON est cohérente
- [ ] les services métier sont utilisés, pas la logique dans le contrôleur
- [ ] le code est testable et lisible

---

## 15. Bonnes pratiques à retenir

- Le controller doit rester fin et lisible.
- Ne mets pas toute la logique métier dans le controller.
- Les services doivent contenir la logique complexe.
- Les réponses doivent être standardisées.
- Vérifie toujours les droits et la validité des données.
- Sois cohérent sur les noms de champs et les structures JSON.

---

## 16. En résumé

Un controller Symfony API bien construit suit ce schéma :

1. déclaration du namespace et des imports,
2. route globale `/api`,
3. injection des services dans le constructeur,
4. méthodes avec routes spécifiques,
5. vérification de sécurité,
6. appels aux services métiers,
7. retour d’un `JsonResponse` propre.

Si tu veux, je peux aussi te générer :

- un template complet de controller API prêt à copier/coller,
- ou un modèle pour un controller spécifique comme `CommentController`, `PostController`, `NotificationController`.
