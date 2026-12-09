<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

use App\Repository\CategoryRepository;

#[Route('/category', format: 'json')]
class CategoryController extends AbstractController
   

{
    //  public function __construct(
    //     private CategoryRepository $categoryRepository,
       

    // )

    // get category by id 

    #[Route('/category/{id}', name: 'app_category', methods: ['GET'], requirements: ['id' => '\\d+'])]
    // #[Route('/users/{id}', name: 'api.users.show', methods: ['GET'], requirements: ['id' => '\\d+'])]
    public function index(int $id): JsonResponse
    // public function show(int $id, #[CurrentUser] User $currentUser): JsonResponse
    {
        return $this->json([
            'message' => 'Welcome to your new controller!',
            'path' => 'src/Controller/CategoryController.php',
        ]);
    }
}
