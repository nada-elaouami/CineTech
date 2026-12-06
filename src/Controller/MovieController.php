<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\Review;
use App\Form\MovieType;
use App\Form\ReviewType;
use App\Repository\CategoryRepository;
use App\Repository\MovieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class MovieController extends AbstractController
{
    #[Route('/catalogue', name: 'app_movie_index', methods: ['GET'])]
    public function index(Request $request, MovieRepository $movies, CategoryRepository $categories): Response
    {
        $search = $request->query->getString('search');
        $categoryId = $request->query->getInt('category') ?: null;

        return $this->render('movie/index.html.twig', [
            'movies' => $movies->findForCatalogue($search, $categoryId),
            'search' => $search,
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'categoryId' => $categoryId,
        ]);
    }

    #[Route('/api/catalogue', name: 'api_movie_list', methods: ['GET'])]
    public function list(MovieRepository $movies): JsonResponse
    {
        return $this->json(array_map(static fn (Movie $movie) => [
            'id' => $movie->getId(),
            'title' => $movie->getTitle(),
            'releaseDate' => $movie->getReleaseDate()?->format('Y-m-d'),
            'durationMinutes' => $movie->getDurationMinutes(),
            'category' => $movie->getCategory()?->getName(),
        ], $movies->findForCatalogue()));
    }

    #[Route('/catalogue/nouveau', name: 'app_movie_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $movie = new Movie();
        $form = $this->createForm(MovieType::class, $movie)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) { $em->persist($movie); $em->flush(); return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()]); }
        return $this->render('movie/form.html.twig', ['form' => $form, 'title' => 'Ajouter un film']);
    }

    #[Route('/catalogue/{id<\d+>}', name: 'app_movie_show', methods: ['GET', 'POST'])]
    public function show(Movie $movie, Request $request, EntityManagerInterface $em): Response
    {
        $review = new Review();
        $form = $this->createForm(ReviewType::class, $review);
        if ($request->isMethod('POST')) {
            $this->denyAccessUnlessGranted('ROLE_USER');
            $form->handleRequest($request);
            if ($form->isSubmitted() && $form->isValid()) {
                $review->setMovie($movie)->setAuthor($this->getUser())->setCreatedAt(new \DateTimeImmutable());
                $em->persist($review); $em->flush();
                return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()]);
            }
        }
        return $this->render('movie/show.html.twig', ['movie' => $movie, 'reviewForm' => $form]);
    }

    #[Route('/catalogue/{id<\d+>}/modifier', name: 'app_movie_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Movie $movie, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MovieType::class, $movie)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) { $em->flush(); return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()]); }
        return $this->render('movie/form.html.twig', ['form' => $form, 'title' => 'Modifier un film']);
    }

    #[Route('/catalogue/{id<\d+>}/supprimer', name: 'app_movie_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Movie $movie, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete_movie_'.$movie->getId(), $request->request->getString('_token'))) { $em->remove($movie); $em->flush(); }
        return $this->redirectToRoute('app_movie_index');
    }
}
