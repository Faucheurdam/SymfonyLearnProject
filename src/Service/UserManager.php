<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $userPasswordHasher,
    ) {
    }

    public function registerUser(User $user, string $plainPassword): void
    {
        $this->assignHashedPassword($user, $plainPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }

    public function changePassword(User $user, string $plainPassword): void
    {
        $this->assignHashedPassword($user, $plainPassword);

        $this->entityManager->flush();
    }

    private function assignHashedPassword(User $user, string $plainPassword): void {
        $user->setPassword(
            $this->userPasswordHasher->hashPassword($user, $plainPassword)
        );
    }
}
