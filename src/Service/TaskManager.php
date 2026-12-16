<?php

namespace App\Service;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use App\Event\TaskCreatedEvent;
use App\Event\TaskCompletedEvent;
use App\Event\TaskReopenedEvent;

class TaskManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function createTask(Task $task, User $owner): void
    {
        $task->setOwner($owner);

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        $this->eventDispatcher->dispatch(
            new TaskCreatedEvent($task)
        );
    }

    public function updateTask(): void
    {
        $this->entityManager->flush();
    }

    public function toggleTaskStatus(Task $task): void
    {
        $task->setIsDone(!$task->isDone());

        $this->entityManager->flush();

        if ($task->isDone()) {
            $this->eventDispatcher->dispatch(
                new TaskCompletedEvent($task)
            );
        } else {
            $this->eventDispatcher->dispatch(
                new TaskReopenedEvent($task)
            );
        }
    }

    public function deleteTask(Task $task): void
    {
        $this->entityManager->remove($task);
        $this->entityManager->flush();
    }
}
