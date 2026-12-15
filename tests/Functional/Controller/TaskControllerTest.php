<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TaskControllerTest extends WebTestCase
{
    public function testOwnerCanViewTask(): void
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

        $userId = $user->getId();
        $taskId = $task->getId();

        try {
            $client->loginUser($user);

            // Act
            $client->request('GET', '/tasks/'.$taskId);

            // Assert
            self::assertResponseStatusCodeSame(200);

        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('task', [
                'id' => $taskId,
            ]);

            $connection->delete('app_user', [
                'id' => $userId,
            ]);
        }
    }

    public function testOtherUserCannotViewTask(): void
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

        $user1Id = $user1->getId();
        $user2Id = $user2->getId();
        $taskId = $task->getId();

        try {
            $client->loginUser($user2);

            // Act
            $client->request('GET', '/tasks/'.$taskId);

            // Assert
            self::assertResponseStatusCodeSame(403);

        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('task', [
                'id' => $taskId,
            ]);

            $connection->delete('app_user', [
                'id' => $user1Id,
            ]);
            
            $connection->delete('app_user', [
                'id' => $user2Id,
            ]);
        }
    }


    public function testOtherUserCannotEditTask(): void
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

        $user1Id = $user1->getId();
        $user2Id = $user2->getId();
        $taskId = $task->getId();

        try {
            $client->loginUser($user2);

            // Act
            $client->request('GET', '/tasks/'.$taskId.'/edit');

            // Assert
            self::assertResponseStatusCodeSame(403);

        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('task', [
                'id' => $taskId,
            ]);

            $connection->delete('app_user', [
                'id' => $user1Id,
            ]);
            
            $connection->delete('app_user', [
                'id' => $user2Id,
            ]);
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

        $user = new User();
        $user->setEmail(
            'owner-'.bin2hex(random_bytes(6)).'@example.test'
        );
        $user->setPassword('unused_test_hash');

        $entityManager->persist($user);
        $entityManager->flush();

        $userId = $user->getId();

        try {
            $client->loginUser($user);

            // Act
            $client->request('GET', '/tasks/0');

            // Assert
            self::assertResponseStatusCodeSame(404);

        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('app_user', [
                'id' => $userId,
            ]);
        }
    }

    public function testToggleTaskWithoutCsrfToken(): void
    {
        // Arrange
        $client = static::createClient();
        
        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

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

        $userId = $user->getId();
        $taskId = $task->getId();

        try {
            $client->loginUser($user);

            // Act
            $client->request(
                'POST',
                '/tasks/'.$taskId.'/toggle'
            );

            // Assert
            self::assertResponseStatusCodeSame(403);

            $task = $repository->find($taskId);

            self::assertNotNull($task);
            self::assertFalse($task->isDone());
        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('task', [
                'id' => $taskId,
            ]);

            $connection->delete('app_user', [
                'id' => $userId,
            ]);
        }
    }

    public function testToggleTaskWithInvalidCsrfToken(): void
    {
        // Arrange
        $client = static::createClient();

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );
        
        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        $connection = $entityManager->getConnection();

        self::assertSame(
            'symfony_learn_test',
            $connection->fetchOne('SELECT DATABASE()')
        );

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

        $userId = $user->getId();
        $taskId = $task->getId();

        try {
            $client->loginUser($user);

            // Act
            $client->request(
                'POST',
                '/tasks/'.$taskId.'/toggle',
                [
                    '_token' => 'invalid_token',
                ]
            );

            // Assert
            self::assertResponseStatusCodeSame(403);

            $task = $repository->find($taskId);

            self::assertNotNull($task);
            self::assertFalse($task->isDone());
        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('task', [
                'id' => $taskId,
            ]);

            $connection->delete('app_user', [
                'id' => $userId,
            ]);
        }
    }

    public function testUserCanCreateTask(): void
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

        $user = new User();
        $user->setEmail(
            'owner-'.bin2hex(random_bytes(6)).'@example.test'
        );
        $user->setPassword('unused_test_hash');

        $entityManager->persist($user);
        $entityManager->flush();

        $userId = $user->getId();

        try {
            $client->loginUser($user);

            // Act
            $client->request('GET', '/tasks/new');

            $client->submitForm(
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

            $client->followRedirect();

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains(
                '.flash-success',
                'La tâche a bien été créée.'
            );

            $crawler = $client->request('GET', '/tasks');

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

        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('task', [
                'owner_id' => $userId,
            ]);

            $connection->delete('app_user', [
                'id' => $userId,
            ]);
        }
    }

    public function testUserCannotCreateInvalidTask(): void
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

        $user = new User();
        $user->setEmail(
            'owner-'.bin2hex(random_bytes(6)).'@example.test'
        );
        $user->setPassword('unused_test_hash');

        $entityManager->persist($user);
        $entityManager->flush();

        $userId = $user->getId();

        try {
            $client->loginUser($user);

            // Act
            $client->request('GET', '/tasks/new');

            $client->submitForm(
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
        } finally {
            // Nettoyage ciblé des données de ce test.
            $connection->delete('task', [
                'owner_id' => $userId,
            ]);

            $connection->delete('app_user', [
                'id' => $userId,
            ]);
        }
    }
}
