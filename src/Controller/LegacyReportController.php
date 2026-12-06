<?php

namespace App\Controller;

use App\Repository\MovieRepository;
use App\Service\LegacyBoxOfficeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;

final class LegacyReportController extends AbstractController
{
    #[Route('/legacy/rapport', name: 'app_legacy_report', methods: ['GET'])]
    public function index(MovieRepository $movies, LegacyBoxOfficeService $legacy): Response
    {
        return $this->render('legacy_report/index.html.twig', [
            'rows' => array_map(static fn ($movie) => ['movie' => $movie, 'badge' => $legacy->badge($movie->getTag()), 'average' => $legacy->averageRating(array_map(static fn ($review) => $review->getRating(), $movie->getReviews()->toArray()))], $movies->findForCatalogue()),
        ]);
    }
}
