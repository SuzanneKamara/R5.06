<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


class ImageController extends AbstractController
{
    #[Route('/image', name: 'app_image')]
    public function index(): JsonResponse
    {
        return $this->json(['error' => 'Image endpoint not implemented.'], Response::HTTP_NOT_IMPLEMENTED);
    }
}
