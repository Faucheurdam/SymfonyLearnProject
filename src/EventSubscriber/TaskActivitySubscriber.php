<?php

namespace App\EventSubscriber;

use App\Event\TaskCompletedEvent;
use App\Event\TaskCreatedEvent;
use App\Event\TaskReopenedEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class TaskActivitySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            TaskCreatedEvent::class => 'onTaskCreated',
            TaskCompletedEvent::class => 'onTaskCompleted',
            TaskReopenedEvent::class => 'onTaskReopened',
        ];
    }

    public function onTaskCreated(TaskCreatedEvent $event): void
    {
        $task = $event->getTask();

        $this->logger->info('Une tâche a été créée.', [
            'task_id' => $task->getId(),
        ]);
    }

    public function onTaskCompleted(TaskCompletedEvent $event): void
    {
        $task = $event->getTask();

        $this->logger->info('Une tâche a été terminée.', [
            'task_id' => $task->getId(),
        ]);
    }

    public function onTaskReopened(TaskReopenedEvent $event): void
    {
        $task = $event->getTask();

        $this->logger->info('Une tâche a été réouverte.', [
            'task_id' => $task->getId(),
        ]);
    }
}
