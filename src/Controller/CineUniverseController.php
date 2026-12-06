<?php

namespace App\Controller;

use App\Entity\CineUniverse;
use App\Entity\User;
use App\Form\CineUniverseType;
use App\Repository\CineUniverseRepository;
use App\Service\CineUniverseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cine-universes', name: 'app_universe_')]
final class CineUniverseController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(CineUniverseRepository $universes): Response
    {
        return $this->render('universe/index.html.twig', ['universes' => $universes->findCommunityUniverses()]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $universe = new CineUniverse();
        $form = $this->createForm(CineUniverseType::class, $universe)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $universe->setOwner($this->getUser());
            $em->persist($universe); $em->flush();
            return $this->redirectToRoute('app_universe_show', ['id' => $universe->getId()]);
        }
        return $this->render('universe/form.html.twig', ['form' => $form, 'title' => 'Créer un univers']);
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    public function show(CineUniverse $universe, CineUniverseService $service): Response
    {
        return $this->render('universe/show.html.twig', ['universe' => $universe, 'movies' => $service->chronologicalOrder($universe), 'totalMinutes' => $service->totalDuration($universe)]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function edit(CineUniverse $universe, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessOwner($universe);
        $form = $this->createForm(CineUniverseType::class, $universe)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) { $em->flush(); return $this->redirectToRoute('app_universe_show', ['id' => $universe->getId()]); }
        return $this->render('universe/form.html.twig', ['form' => $form, 'title' => 'Modifier un univers']);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(CineUniverse $universe, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessOwner($universe);
        if ($this->isCsrfTokenValid('delete_universe_'.$universe->getId(), $request->request->getString('_token'))) { $em->remove($universe); $em->flush(); }
        return $this->redirectToRoute('app_universe_index');
    }

    private function denyUnlessOwner(CineUniverse $universe): void
    {
        if ($universe->getOwner()?->getId() !== $this->getUser()?->getId()) { throw $this->createAccessDeniedException(); }
    }
}
