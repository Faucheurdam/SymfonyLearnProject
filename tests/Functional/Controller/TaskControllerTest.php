<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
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
                'owner_id' => $userId,
            ]);

            $connection->delete('app_user', [
                'id' => $userId,
            ]);
        }
    }
}
