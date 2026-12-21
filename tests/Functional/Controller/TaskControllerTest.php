<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Doctrine\DBAL\Connection;

final class TaskControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private TaskRepository $repository;
    private EntityManagerInterface $entityManager;
    private Connection $connection;
    private ?int $userIdToClean = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();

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
    }

    protected function tearDown(): void
    {
        try {
            if (
                isset($this->connection)
                && $this->connection->isTransactionActive()
            ) {
                $this->connection->rollBack();
            }

            if ($this->userIdToClean !== null) {
                $this->cleanUserData($this->userIdToClean);
            }

            if (isset($this->entityManager)) {
                $this->entityManager->clear();
            }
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

    private function createTask(User $owner, string $title, bool $isDone = false): Task
    {
        $task = new Task();
        $task->setTitle($title);
        $task->setOwner($owner);
        $task->setIsDone($isDone);

        $this->entityManager->persist($task);

        return $task;
    }

    private function cleanUserData(int $userId): void
    {
        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

        $connection->delete('task', [
            'owner_id' => $userId,
        ]);

        $connection->delete('app_user', [
            'id' => $userId,
        ]);
    }

    // Tests

    public function testOwnerCanViewTask(): void
    {
        // Arrange
        $this->connection->beginTransaction();

        $user = $this->createUser();
        $task = $this->createTask($user, 'Ma tâche de test');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($user);

        // Act
        $this->client->request('GET', '/tasks/'.$taskId);

        // Assert
        self::assertResponseStatusCodeSame(200);
    }

    public function testOtherUserCannotViewTask(): void
    {
        // Arrange
        $this->connection->beginTransaction();

        $user1 = $this->createUser();
        $user2 = $this->createUser();
        $task = $this->createTask($user1, 'Ma tâche de test');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($user2);

        // Act
        $this->client->request('GET', '/tasks/'.$taskId);

        // Assert
        self::assertResponseStatusCodeSame(403);
    }


    public function testOtherUserCannotEditTask(): void
    {
        // Arrange
        $this->connection->beginTransaction();

        $user1 = $this->createUser();
        $user2 = $this->createUser();
        $task = $this->createTask($user1, 'Ma tâche de test');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($user2);

        // Act
        $this->client->request('GET', '/tasks/'.$taskId.'/edit');

        // Assert
        self::assertResponseStatusCodeSame(403);
    }

    public function testUserCannotViewNonExistingTask(): void
    {
        // Arrange
        $this->connection->beginTransaction();

        $user = $this->createUser();

        $this->entityManager->flush();


        $this->client->loginUser($user);

        // Act
        $this->client->request('GET', '/tasks/0');

        // Assert
        self::assertResponseStatusCodeSame(404);
    }

    public function testToggleTaskWithoutCsrfToken(): void
    {
        // Arrange
        $this->connection->beginTransaction();

        $user = $this->createUser();
        $task = $this->createTask($user, 'Ma tâche de test');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($user);

        // Act
        $this->client->request(
            'POST',
            '/tasks/'.$taskId.'/toggle'
        );

        // Assert
        self::assertResponseStatusCodeSame(403);

        $this->entityManager->clear();

        $task = $this->repository->find($taskId);

        self::assertNotNull($task);
        self::assertFalse($task->isDone());
    }

    public function testToggleTaskWithInvalidCsrfToken(): void
    {
        // Arrange
        $this->connection->beginTransaction();

        $user = $this->createUser();
        $task = $this->createTask($user, 'Ma tâche de test');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($user);

        // Act
        $this->client->request(
            'POST',
            '/tasks/'.$taskId.'/toggle',
            [
                '_token' => 'invalid_token',
            ]
        );

        // Assert
        self::assertResponseStatusCodeSame(403);

        $this->entityManager->clear();

        $task = $this->repository->find($taskId);

        self::assertNotNull($task);
        self::assertFalse($task->isDone());
    }

    public function testUserCanCreateTask(): void
    {
        // Arrange
        $user = $this->createUser();

        $this->entityManager->flush();

        $userId = $user->getId();

        $this->userIdToClean = $userId;

        $this->client->loginUser($user);

        // Act
        $this->client->request('GET', '/tasks/new');

        $this->client->submitForm(
            'Créer', 
            [
                'task[title]' => 'Nouvelle tâche de test',
                'task[description]' => 'Créée depuis PHPUnit',
            ],
            'POST',
            ['HTTP_ORIGIN' => 'http://localhost',]
        );

        // Assert
        self::assertResponseRedirects('/tasks');

        $crawler = $this->client->followRedirect();

        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains(
            '.flash-success',
            'La tâche a bien été créée.'
        );

        self::assertCount(
            1,
            $crawler->filter('.task-item')
        );

        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        $task = $repository->findOneBy([
            'title' => 'Nouvelle tâche de test',
            'owner' => $userId,
        ]);

        self::assertNotNull($task);
        self::assertSame($userId, $task->getOwner()?->getId());
    }

    public function testUserCannotCreateInvalidTask(): void
    {
        // Arrange
        $user = $this->createUser();

        $this->entityManager->flush();

        $userId = $user->getId();

        $this->userIdToClean = $userId;

        $this->client->loginUser($user);

        // Act
        $this->client->request('GET', '/tasks/new');

        $this->client->submitForm(
            'Créer', 
            [
                'task[title]' => 'AB',
                'task[description]' => 'Créée depuis PHPUnit',
            ],
            'POST',
            ['HTTP_ORIGIN' => 'http://localhost',]
        );

        // Assert
        self::assertResponseStatusCodeSame(422);

        self::assertRouteSame('app_task_new');

        self::assertSelectorTextContains(
            'form',
            'Le titre doit contenir au moins 3 caractères.'
        );

        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        self::assertSame(
            0,
            $repository->count(['owner' => $userId])
        );
    }
}
