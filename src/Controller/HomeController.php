<?php

namespace App\Controller;

use App\Repository\MovieRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(MovieRepository $movies): Response
    {
        return $this->render('home/index.html.twig', [
            'popularMovies' => $movies->findPopularForHome(),
            'recentMovies' => $movies->findRecentlyAddedForHome(),
        ]);
    }
}
