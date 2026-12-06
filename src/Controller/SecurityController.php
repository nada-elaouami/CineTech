<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $auth): Response
    {
        return $this->render('security/login.html.twig', ['last_username' => $auth->getLastUsername(), 'error' => $auth->getLastAuthenticationError()]);
    }

    #[Route('/deconnexion', name: 'app_logout', methods: ['POST'])]
    public function logout(): never { throw new \LogicException('The firewall intercepts this route.'); }

    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $errors = [];
        if ($request->isMethod('POST') && $this->isCsrfTokenValid('register', $request->request->getString('_token'))) {
            $email = trim($request->request->getString('email'));
            $password = $request->request->getString('password');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Adresse e-mail invalide.'; }
            if (mb_strlen($password) < 12) { $errors[] = 'Le mot de passe doit contenir au moins 12 caractères.'; }
            if ($em->getRepository(User::class)->findOneBy(['email' => $email])) { $errors[] = 'Cette adresse est déjà utilisée.'; }
            if ($errors === []) {
                $user = (new User())->setEmail($email);
                $user->setPassword($hasher->hashPassword($user, $password));
                $em->persist($user); $em->flush();
                return $this->redirectToRoute('app_login');
            }
        }
        return $this->render('security/register.html.twig', ['errors' => $errors]);
    }
}
