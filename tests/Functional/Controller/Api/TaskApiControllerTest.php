<?php

namespace App\Tests\Functional\Controller\Api;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Doctrine\DBAL\Connection;

final class TaskApiControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();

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

    private function createTask(User $owner, string $title, bool $isDone = false): Task
    {
        $task = new Task();
        $task->setTitle($title);
        $task->setOwner($owner);
        $task->setIsDone($isDone);

        $this->entityManager->persist($task);

        return $task;
    }

    private function getJsonResponse(): array
    {
        $data = json_decode(
            $this->client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertIsArray($data);

        return $data;
    }

    // Tests

    public function testAnonymousUserCannotAccessTaskApi(): void
    {
        // Arrange

        // Act
        $this->client->request('GET', '/api/tasks');

        // Assert
        self::assertResponseRedirects('/login', Response::HTTP_FOUND);

        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_login');
    }

    public function testUserCanListOwnTasks(): void
    {
        // Arrange
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $task = $this->createTask($owner, 'Ma tâche');
        $this->createTask($otherUser, 'Tâche privée');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($owner);

        // Act
        $this->client->request('GET', '/api/tasks');

        // Assert
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertResponseHeaderSame(
            'Content-Type',
            'application/json'
        );

        $data = $this->getJsonResponse();

        self::assertCount(1, $data);
        self::assertEqualsCanonicalizing(
            ['id', 'title', 'description', 'done', 'createdAt'],
            array_keys($data[0])
        );
        self::assertSame($taskId, $data[0]['id']);
        self::assertSame('Ma tâche', $data[0]['title']);
        self::assertFalse($data[0]['done']);
        self::assertNull($data[0]['description']);
    }

    public function testUserCanViewOwnTask(): void
    {
        // Arrange
        $user = $this->createUser();
        $task = $this->createTask($user, 'Ma tâche de test');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($user);

        // Act
        $this->client->request('GET', '/api/tasks/'.$taskId);

        // Assert
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertResponseHeaderSame(
            'Content-Type',
            'application/json'
        );

        $data = $this->getJsonResponse();

        self::assertEqualsCanonicalizing(
            ['id', 'title', 'description', 'done', 'createdAt'],
            array_keys($data)
        );
        self::assertSame($taskId, $data['id']);
        self::assertSame('Ma tâche de test', $data['title']);
        self::assertFalse($data['done']);
        self::assertNull($data['description']);
    }

    public function testUserWithoutTasksReceivesEmptyArray(): void
    {
        // Arrange
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $this->createTask($otherUser, 'Tâche privée');

        $this->entityManager->flush();

        $this->client->loginUser($owner);

        // Act
        $this->client->request('GET', '/api/tasks');

        // Assert
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertResponseHeaderSame(
            'Content-Type',
            'application/json'
        );

        self::assertSame(
            '[]',
            trim($this->client->getResponse()->getContent())
        );
    }

    public function testUserCannotViewOtherUserTask(): void
    {
        // Arrange
        $user1 = $this->createUser();
        $user2 = $this->createUser();
        $task = $this->createTask($user1, 'Ma tâche de test');

        $this->entityManager->flush();

        $taskId = $task->getId();

        $this->client->loginUser($user2);

        // Act
        $this->client->request('GET', '/api/tasks/'.$taskId);

        // Assert
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testUserCannotViewNonExistingTask(): void
    {
        // Arrange
        $user = $this->createUser();

        $this->entityManager->flush();

        $this->client->loginUser($user);

        // Act
        $this->client->request('GET', '/api/tasks/0');

        // Assert
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}
