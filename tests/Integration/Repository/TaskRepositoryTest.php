<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Task;
use App\Entity\User;
use App\Repository\TaskRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class TaskRepositoryTest extends KernelTestCase
{
    public function testFindFilteredTasksByOwner(): void
    {
        // Arrange
        self::bootKernel();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        $connection = $entityManager->getConnection();

        // Sécurité : vérifier la base avant toute écriture.
        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

        $connection->beginTransaction();

        try {
            $owner = new User();
            $owner->setEmail('owner@example.test');
            $owner->setPassword('unused_test_hash');

            $otherUser = new User();
            $otherUser->setEmail('other@example.test');
            $otherUser->setPassword('unused_test_hash');

            $task = new Task();
            $task->setTitle('Ma tâche');
            $task->setOwner($owner);

            $otherTask = new Task();
            $otherTask->setTitle('Tâche privée');
            $otherTask->setOwner($otherUser);

            $entityManager->persist($owner);
            $entityManager->persist($otherUser);
            $entityManager->persist($task);
            $entityManager->persist($otherTask);
            $entityManager->flush();

            $ownerId = $owner->getId();
            $taskId = $task->getId();

            // Vider l'Identity Map.
            $entityManager->clear();

            $owner = $entityManager->find(
                User::class,
                $ownerId
            );

            self::assertInstanceOf(User::class, $owner);

            // Act
            $results = $repository->findFilteredTasks($owner);

            // Assert
            self::assertCount(1, $results);
            self::assertSame($taskId, $results[0]->getId());
            self::assertSame('Ma tâche', $results[0]->getTitle());
        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
    }

    #[DataProvider('filterProvider')]
    public function testFindFilteredTasks(?bool $isDone, ?string $search, array $expectedTitles): void
    {
        // Arrange
        self::bootKernel();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        $connection = $entityManager->getConnection();

        // Sécurité : vérifier la base avant toute écriture.
        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

        $connection->beginTransaction();

        try {
            $user1 = new User();
            $user1->setEmail('user1@example.test');
            $user1->setPassword('unused_test_hash');

            $user2 = new User();
            $user2->setEmail('user2@example.test');
            $user2->setPassword('unused_test_hash');

            $task1 = new Task();
            $task1->setTitle('Apprendre Symfony');
            $task1->setOwner($user1);
            $task1->setIsDone(true);

            $task2 = new Task();
            $task2->setTitle('Apprendre Doctrine');
            $task2->setOwner($user1);

            $task3 = new Task();
            $task3->setTitle('Apprendre PHPUnit');
            $task3->setOwner($user1);

            $task4 = new Task();
            $task4->setTitle('Apprendre Symfony');
            $task4->setOwner($user2);
            $task4->setIsDone(true);

            $task5 = new Task();
            $task5->setTitle('Apprendre PHPUnit');
            $task5->setOwner($user2);

            $entityManager->persist($user1);
            $entityManager->persist($user2);
            $entityManager->persist($task1);
            $entityManager->persist($task2);
            $entityManager->persist($task3);
            $entityManager->persist($task4);
            $entityManager->persist($task5);
            $entityManager->flush();

            $user1Id = $user1->getId();

            // Vider l'Identity Map.
            $entityManager->clear();

            $user1 = $entityManager->find(
                User::class,
                $user1Id
            );

            self::assertInstanceOf(User::class, $user1);

            // Act
            $results = $repository->findFilteredTasks($user1, $isDone, $search);

            // Assert
            self::assertCount(count($expectedTitles), $results);

            $actualTitles = array_map(
                fn (Task $task): ?string => $task->getTitle(),
                $results
            );
            sort($expectedTitles);
            sort($actualTitles);

            self::assertSame($expectedTitles, $actualTitles);
        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
    }

    public function testFindFilteredTasksOrderByCreatedAt(): void
    {
        // Arrange
        self::bootKernel();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        $connection = $entityManager->getConnection();

        // Sécurité : vérifier la base avant toute écriture.
        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

        $connection->beginTransaction();

        try {
            $user1 = new User();
            $user1->setEmail('user1@example.test');
            $user1->setPassword('unused_test_hash');

            $task1 = new Task();
            $task1->setTitle('Apprendre Symfony');
            $task1->setOwner($user1);
            $task1->setIsDone(true);
            $task1->setCreatedAt(new \DateTimeImmutable('2026-12-10 10:00:00'));

            $task2 = new Task();
            $task2->setTitle('Apprendre Doctrine');
            $task2->setOwner($user1);
            $task1->setCreatedAt(new \DateTimeImmutable('2026-12-12 10:00:00'));

            $task3 = new Task();
            $task3->setTitle('Apprendre PHPUnit');
            $task3->setOwner($user1);
            $task1->setCreatedAt(new \DateTimeImmutable('2026-12-11 10:00:00'));

            $entityManager->persist($user1);
            $entityManager->persist($task1);
            $entityManager->persist($task2);
            $entityManager->persist($task3);
            $entityManager->flush();

            $user1Id = $user1->getId();

            // Vider l'Identity Map.
            $entityManager->clear();

            $user1 = $entityManager->find(
                User::class,
                $user1Id
            );

            self::assertInstanceOf(User::class, $user1);

            // Act
            $results = $repository->findFilteredTasks($user1);

            // Assert
            self::assertCount(3, $results);

            $actualTitles = array_map(
                fn (Task $task): ?string => $task->getTitle(),
                $results
            );

            self::assertSame(['Apprendre Doctrine', 'Apprendre PHPUnit', 'Apprendre Symfony'], $actualTitles);
        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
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
