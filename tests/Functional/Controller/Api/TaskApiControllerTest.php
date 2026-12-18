<?php

namespace App\Tests\Functional\Controller\Api;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class TaskApiControllerTest extends WebTestCase
{
    public function testAnonymousUserCannotAccessTaskApi(): void
    {
        // Arrange
        $client = static::createClient();

        // Act
        $client->request('GET', '/api/tasks');

        // Assert
        self::assertResponseRedirects('/login', Response::HTTP_FOUND);

        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_login');
    }

    public function testUserCanListOwnTasks(): void
    {
        // Arrange
        $client = static::createClient();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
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

            $taskId = $task->getId();

            $client->loginUser($owner);

            // Act
            $client->request('GET', '/api/tasks');

            // Assert
            self::assertResponseStatusCodeSame(Response::HTTP_OK);
            self::assertResponseHeaderSame(
                'Content-Type',
                'application/json'
            );

            $data = json_decode(
                $client->getResponse()->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            self::assertCount(1, $data);
            self::assertEqualsCanonicalizing(
                ['id', 'title', 'description', 'done', 'createdAt'],
                array_keys($data[0])
            );
            self::assertSame($taskId, $data[0]['id']);
            self::assertSame('Ma tâche', $data[0]['title']);
            self::assertFalse($data[0]['done']);
            self::assertNull($data[0]['description']);
        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
    }

    public function testUserCanViewOwnTask(): void
    {
        // Arrange
        $client = static::createClient();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

        $connection->beginTransaction();

        try {
            $user = new User();
            $user->setEmail(
                'owner-'.bin2hex(random_bytes(6)).'@example.test'
            );
            $user->setPassword('unused_test_hash');

            $task = new Task();
            $task->setTitle('Ma tâche de test');
            $task->setOwner($user);

            $entityManager->persist($user);
            $entityManager->persist($task);
            $entityManager->flush();

            $taskId = $task->getId();

            $client->loginUser($user);

            // Act
            $client->request('GET', '/api/tasks/'.$taskId);

            // Assert
            self::assertResponseStatusCodeSame(Response::HTTP_OK);
            self::assertResponseHeaderSame(
                'Content-Type',
                'application/json'
            );

            $data = json_decode(
                $client->getResponse()->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            self::assertEqualsCanonicalizing(
                ['id', 'title', 'description', 'done', 'createdAt'],
                array_keys($data)
            );
            self::assertSame($taskId, $data['id']);
            self::assertSame('Ma tâche de test', $data['title']);
            self::assertFalse($data['done']);
            self::assertNull($data['description']);

        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
    }

    public function testUserWithoutTasksReceivesEmptyArray(): void
    {
        // Arrange
        $client = static::createClient();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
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

            $otherTask = new Task();
            $otherTask->setTitle('Tâche privée');
            $otherTask->setOwner($otherUser);

            $entityManager->persist($owner);
            $entityManager->persist($otherUser);
            $entityManager->persist($otherTask);
            $entityManager->flush();

            $client->loginUser($owner);

            // Act
            $client->request('GET', '/api/tasks');

            // Assert
            self::assertResponseStatusCodeSame(Response::HTTP_OK);
            self::assertResponseHeaderSame(
                'Content-Type',
                'application/json'
            );

            $data = json_decode(
                $client->getResponse()->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            self::assertSame([], $data);
        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
    }

    public function testUserCannotViewOtherUserTask(): void
    {
        // Arrange
        $client = static::createClient();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

        $connection->beginTransaction();

        try {
            $user1 = new User();
            $user1->setEmail(
                'owner-'.bin2hex(random_bytes(6)).'@example.test'
            );
            $user1->setPassword('unused_test_hash');
            
            $user2 = new User();
            $user2->setEmail(
                'other-'.bin2hex(random_bytes(6)).'@example.test'
            );
            $user2->setPassword('unused_test_hash');

            $task = new Task();
            $task->setTitle('Ma tâche de test');
            $task->setOwner($user1);

            $entityManager->persist($user1);
            $entityManager->persist($user2);
            $entityManager->persist($task);
            $entityManager->flush();

            $taskId = $task->getId();

            $client->loginUser($user2);

            // Act
            $client->request('GET', '/api/tasks/'.$taskId);

            // Assert
            self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
    }

    public function testUserCannotViewNonExistingTask(): void
    {
        // Arrange
        $client = static::createClient();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

        $connection->beginTransaction();

        try {
            $user = new User();
            $user->setEmail(
                'owner-'.bin2hex(random_bytes(6)).'@example.test'
            );
            $user->setPassword('unused_test_hash');

            $entityManager->persist($user);
            $entityManager->flush();

            $client->loginUser($user);

            // Act
            $client->request('GET', '/api/tasks/0');

            // Assert
            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        } finally {
            $connection->rollBack();
            $entityManager->clear();
        }
    }
}
