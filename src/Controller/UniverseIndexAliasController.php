<?php

namespace App\Controller;

use App\Repository\CineUniverseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UniverseIndexAliasController extends AbstractController
{
    #[Route('/univers', name: 'app_univers_index', methods: ['GET'])]
    public function index(CineUniverseRepository $universes): Response
    {
        return $this->render('universe/index.html.twig', ['universes' => $universes->findCommunityUniverses()]);
    }
}
