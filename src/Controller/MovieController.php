<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class MovieController extends AbstractController
{
    #[Route('/catalogue', name: 'app_movie_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = $request->query->get('search');

        return $this->render('movie/index.html.twig', [
            'search' => $search,
        ]);
    }

    #[Route('/catalogue/{id}', name: 'app_movie_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): Response
    {
        return new Response("Affichage du film n°" . $id);
    }

    #[Route('/api/catalogue', name: 'api_movie_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return $this->json([
            ['id' => 1, 'title' => 'Inception'],
            ['id' => 2, 'title' => 'Interstellar'],
            ['id' => 3, 'title' => 'Avatar'],
        ]);
    }
}