<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\UserManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class UserManagerTest extends TestCase
{
    #[DataProvider('passwordHashProvider')]
    public function testRegisterUser(string $plainPassword, string $hashedPassword): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $passwordHasher = $this->createMock(
            UserPasswordHasherInterface::class
        );

        $user = new User();

        $entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->identicalTo($user));

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $passwordHasher
            ->expects($this->once())
            ->method('hashPassword')
            ->with($user, $plainPassword)
            ->willReturn($hashedPassword);

        $userManager = new UserManager($entityManager, $passwordHasher);

        // Act
        $userManager->registerUser($user, $plainPassword);

        // Assert
        self::assertSame($hashedPassword, $user->getPassword());
    }

    #[DataProvider('passwordHashProvider')]
    public function testChangePassword(string $plainPassword, string $hashedPassword): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $passwordHasher = $this->createMock(
            UserPasswordHasherInterface::class
        );

        $user = new User();

        $entityManager
            ->expects($this->never())
            ->method('persist');

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $passwordHasher
            ->expects($this->once())
            ->method('hashPassword')
            ->with($user, $plainPassword)
            ->willReturn($hashedPassword);

        $userManager = new UserManager($entityManager, $passwordHasher);

        // Act
        $userManager->changePassword($user, $plainPassword);

        // Assert
        self::assertSame($hashedPassword, $user->getPassword());
    }

    public static function passwordHashProvider(): iterable
    {
        yield 'hash du mot de passe' => ['plain_password', 'hashed_password'];
    }
}
