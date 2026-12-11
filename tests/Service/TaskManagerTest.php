<?php

namespace App\Tests\Service;

use App\Entity\Task;
use App\Entity\User;
use App\Service\TaskManager;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class TaskManagerTest extends TestCase
{
    public function testCreateTask(): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $task = new Task();
        $user = new User();

        $entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->identicalTo($task));

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $taskManager = new TaskManager($entityManager);

        // Act
        $taskManager->createTask($task, $user);

        // Assert
        self::assertSame($user, $task->getOwner());
    }

    public function testUpdateTask(): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $taskManager = new TaskManager($entityManager);

        // Act
        $taskManager->updateTask();

        // Assert
    }

    #[DataProvider('statusProvider')]
    public function testToggleTaskStatus(bool $initialStatus, bool $expectedStatus): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $taskManager = new TaskManager($entityManager);

        $task = new Task();
        $task->setIsDone($initialStatus);

        // Act
        $taskManager->toggleTaskStatus($task);

        // Assert
        self::assertSame($expectedStatus, $task->isDone());
    }

    public function testDeleteTask(): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $task = new Task();

        $entityManager
            ->expects($this->once())
            ->method('remove')
            ->with($this->identicalTo($task));

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $taskManager = new TaskManager($entityManager);

        // Act
        $taskManager->deleteTask($task);

        // Assert
    }

    public static function statusProvider(): iterable
    {
        yield 'terminer une tâche' => [false, true];
        yield 'rouvrir une tâche' => [true, false];
    }
}
