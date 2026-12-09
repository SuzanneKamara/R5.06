<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;


class ImageController extends AbstractController

{
    #[Route('/image', name: 'app_image')]
    public function index(): JsonResponse
    {
        // $entity = $this->imageRepository->findOneBy(['id' => $id]);
        // return $this->json([
        //     'image' => [
        //         'id' => $entity->getId(),
        //         'url' => $entity->getUrl(),
        //     ]
        // ]);
    }
}
