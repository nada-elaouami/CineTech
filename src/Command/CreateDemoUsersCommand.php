<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:demo-users:create', description: 'Create or refresh local demo accounts with random passwords')]
final class CreateDemoUsersCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly UserPasswordHasherInterface $hasher) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ([['demo.user@cinetech.local', ['ROLE_USER']], ['demo.admin@cinetech.local', ['ROLE_ADMIN']]] as [$email, $roles]) {
            $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
            $created = $user === null;
            if ($created) {
                $user = (new User())->setEmail($email)->setRoles($roles);
                $this->em->persist($user);
            }

            $password = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
            $user->setPassword($this->hasher->hashPassword($user, $password));
            $status = $created ? 'créé' : 'mis à jour';
            $output->writeln(sprintf('<info>%s (%s)</info> — nouveau mot de passe : <comment>%s</comment>', $email, $status, $password));
        }
        $this->em->flush();
        return Command::SUCCESS;
    }
}
