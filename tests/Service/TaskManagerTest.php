<?php

namespace App\Tests\Service;

use App\Entity\Task;
use App\Entity\User;
use App\Service\TaskManager;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use App\Event\TaskCreatedEvent;
use App\Event\TaskCompletedEvent;
use App\Event\TaskReopenedEvent;

final class TaskManagerTest extends TestCase
{
    public function testCreateTask(): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $eventDispatcher = $this->createMock(
            EventDispatcherInterface::class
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

        $eventDispatcher
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(
                static fn (object $event): bool =>
                    $event instanceof TaskCreatedEvent
                    && $event->getTask() === $task
            ))
            ->willReturnArgument(0);

        $taskManager = new TaskManager($entityManager, $eventDispatcher);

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

        $eventDispatcher = $this->createMock(
            EventDispatcherInterface::class
        );

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $eventDispatcher
            ->expects($this->never())
            ->method('dispatch');

        $taskManager = new TaskManager($entityManager, $eventDispatcher);

        // Act
        $taskManager->updateTask();

        // Assert
    }

    #[DataProvider('statusProvider')]
    public function testToggleTaskStatus(bool $initialStatus, bool $expectedStatus, string $expectedEventClass): void
    {
        // Arrange
        $entityManager = $this->createMock(
            EntityManagerInterface::class
        );

        $eventDispatcher = $this->createMock(
            EventDispatcherInterface::class
        );

        $task = new Task();

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $eventDispatcher
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(
                static fn (object $event): bool =>
                    $event instanceof $expectedEventClass
                    && $event->getTask() === $task
            ))
            ->willReturnArgument(0);

        $taskManager = new TaskManager($entityManager, $eventDispatcher);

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

        $eventDispatcher = $this->createMock(
            EventDispatcherInterface::class
        );

        $task = new Task();

        $entityManager
            ->expects($this->once())
            ->method('remove')
            ->with($this->identicalTo($task));

        $entityManager
            ->expects($this->once())
            ->method('flush');

        $eventDispatcher
            ->expects($this->never())
            ->method('dispatch');

        $taskManager = new TaskManager($entityManager, $eventDispatcher);

        // Act
        $taskManager->deleteTask($task);

        // Assert
    }

    public static function statusProvider(): iterable
    {
        yield 'terminer une tâche' => [false, true, TaskCompletedEvent::class];
        yield 'réouvrir une tâche' => [true, false, TaskReopenedEvent::class];
    }
}
