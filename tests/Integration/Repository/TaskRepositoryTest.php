<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Task;
use App\Entity\User;
use App\Repository\TaskRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Doctrine\DBAL\Connection;

final class TaskRepositoryTest extends KernelTestCase
{
    private TaskRepository $repository;
    private EntityManagerInterface $entityManager;
    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();

        $this->repository = static::getContainer()->get(
            TaskRepository::class
        );

        $this->entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->connection = $this->entityManager->getConnection();

        // Sécurité : vérifier la base avant toute écriture.
        self::assertSame(
            'symfony_learn_test',
            $this->connection->fetchOne('SELECT DATABASE()')
        );

        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->connection) && $this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            $this->entityManager->clear();
        } finally {
            parent::tearDown();
        }
    }

    // Fonctions internes

    private function createUser(): User
    {
        $user = new User();
        $user->setEmail('user'.bin2hex(random_bytes(6)).'@example.test');
        $user->setPassword('user_test_hash');

        $this->entityManager->persist($user);

        return $user;
    }

    private function createTask(User $owner, string $title, bool $isDone = false, ?DateTimeImmutable $createdAt = null): Task
    {
        $task = new Task();
        $task->setTitle($title);
        $task->setOwner($owner);
        $task->setIsDone($isDone);

        if ($createdAt !== null) {
            $task->setCreatedAt($createdAt);
        }

        $this->entityManager->persist($task);

        return $task;
    }

    // Tests

    public function testFindFilteredTasksByOwner(): void
    {
        // Arrange
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $task = $this->createTask($owner, 'Ma tâche');
        $this->createTask($otherUser, 'Tâche privée');

        $this->entityManager->flush();

        $ownerId = $owner->getId();
        $taskId = $task->getId();

        // Vider l'Identity Map.
        $this->entityManager->clear();

        $owner = $this->entityManager->find(
            User::class,
            $ownerId
        );

        self::assertInstanceOf(User::class, $owner);

        // Act
        $results = $this->repository->findFilteredTasks($owner);

        // Assert
        self::assertCount(1, $results);
        self::assertSame($taskId, $results[0]->getId());
        self::assertSame('Ma tâche', $results[0]->getTitle());
    }

    #[DataProvider('filterProvider')]
    public function testFindFilteredTasks(?bool $isDone, ?string $search, array $expectedTitles): void
    {
        // Arrange
        $user1 = $this->createUser();
        $user2 = $this->createUser();
        $this->createTask($user1, 'Apprendre Symfony', true);
        $this->createTask($user1, 'Apprendre Doctrine');
        $this->createTask($user1, 'Apprendre PHPUnit');
        $this->createTask($user2, 'Apprendre Symfony', true);
        $this->createTask($user2, 'Apprendre PHPUnit');

        $this->entityManager->flush();

        $user1Id = $user1->getId();

        // Vider l'Identity Map.
        $this->entityManager->clear();

        $user1 = $this->entityManager->find(
            User::class,
            $user1Id
        );

        self::assertInstanceOf(User::class, $user1);

        // Act
        $results = $this->repository->findFilteredTasks($user1, $isDone, $search);

        // Assert
        self::assertCount(count($expectedTitles), $results);

        $actualTitles = array_map(
            fn (Task $task): ?string => $task->getTitle(),
            $results
        );
        sort($expectedTitles);
        sort($actualTitles);

        self::assertSame($expectedTitles, $actualTitles);
    }

    public function testFindFilteredTasksOrderByCreatedAt(): void
    {
        // Arrange
        $user1 = $this->createUser();

        $this->createTask($user1, 'Apprendre Symfony', true, new \DateTimeImmutable('2026-12-10 10:00:00'));
        $this->createTask($user1, 'Apprendre Doctrine', false, new \DateTimeImmutable('2026-12-12 10:00:00'));
        $this->createTask($user1, 'Apprendre PHPUnit', false, new \DateTimeImmutable('2026-12-11 10:00:00'));

        $this->entityManager->flush();

        $user1Id = $user1->getId();

        // Vider l'Identity Map.
        $this->entityManager->clear();

        $user1 = $this->entityManager->find(
            User::class,
            $user1Id
        );

        self::assertInstanceOf(User::class, $user1);

        // Act
        $results = $this->repository->findFilteredTasks($user1);

        // Assert
        self::assertCount(3, $results);

        $actualTitles = array_map(
            fn (Task $task): ?string => $task->getTitle(),
            $results
        );

        self::assertSame(['Apprendre Doctrine', 'Apprendre PHPUnit', 'Apprendre Symfony'], $actualTitles);
    }

    public static function filterProvider(): iterable
    {
        yield 'Toutes les tâches' => [null, null, ['Apprendre Symfony', 'Apprendre Doctrine', 'Apprendre PHPUnit']];
        yield 'Uniquement les tâches terminées' => [true, null, ['Apprendre Symfony']];
        yield 'Uniquement les tâches en cours' => [false, null, ['Apprendre Doctrine', 'Apprendre PHPUnit']];
        yield 'Recherche « Symfony »' => [null, 'Symfony', ['Apprendre Symfony']];
        yield 'Recherche « Apprendre »' => [null, 'Apprendre', ['Apprendre Symfony', 'Apprendre Doctrine', 'Apprendre PHPUnit']];
        yield 'Recherche « Inexistant »' => [null, 'Inexistant', []];
        yield 'Statut en cours + recherche « PHPUnit »' => [false, 'PHPUnit', ['Apprendre PHPUnit']];
        yield 'Statut terminé + recherche « PHPUnit »' => [true, 'PHPUnit', []];
        yield 'Recherche composée uniquement d\'espaces' => [null, ' ', ['Apprendre Symfony', 'Apprendre Doctrine', 'Apprendre PHPUnit']];
    }
}
