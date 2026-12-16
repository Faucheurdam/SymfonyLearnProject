<?php

namespace App\Tests\EventSubscriber;

use App\Entity\Task;
use App\Event\TaskCompletedEvent;
use App\Event\TaskCreatedEvent;
use App\Event\TaskReopenedEvent;
use App\EventSubscriber\TaskActivitySubscriber;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class TaskActivitySubscriberTest extends TestCase
{
    public function testOnTaskCreated(): void
    {
        // Arrange
        $logger = $this->createMock(
            LoggerInterface::class
        );

        $task = $this->createStub(Task::class);
        $task->method('getId')->willReturn(1);

        $event = new TaskCreatedEvent($task);

        $logger
            ->expects($this->once())
            ->method('info')
            ->with(
                'Une tâche a été créée.',
                ['task_id' => 1]
            );

        $subscriber = new TaskActivitySubscriber($logger);

        // Act
        $subscriber->onTaskCreated($event);
    }

    public function testOnTaskCompleted(): void
    {
        // Arrange
        $logger = $this->createMock(
            LoggerInterface::class
        );

        $task = $this->createStub(Task::class);
        $task->method('getId')->willReturn(1);

        $event = new TaskCompletedEvent($task);

        $logger
            ->expects($this->once())
            ->method('info')
            ->with(
                'Une tâche a été terminée.',
                ['task_id' => 1]
            );

        $subscriber = new TaskActivitySubscriber($logger);

        // Act
        $subscriber->onTaskCompleted($event);
    }

    public function testOnTaskReopened(): void
    {
        // Arrange
        $logger = $this->createMock(
            LoggerInterface::class
        );

        $task = $this->createStub(Task::class);
        $task->method('getId')->willReturn(1);

        $event = new TaskReopenedEvent($task);

        $logger
            ->expects($this->once())
            ->method('info')
            ->with(
                'Une tâche a été réouverte.',
                ['task_id' => 1]
            );

        $subscriber = new TaskActivitySubscriber($logger);

        // Act
        $subscriber->onTaskReopened($event);
    }
}
