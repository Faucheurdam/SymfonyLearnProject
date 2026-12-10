<?php

namespace App\Service;

use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class TaskManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function createTask(Task $task, User $owner): void
    {
        $task->setOwner($owner);

        $this->entityManager->persist($task);
        $this->entityManager->flush();
    }

    public function updateTask(): void
    {
        $this->entityManager->flush();
    }

    public function toggleTaskStatus(Task $task): void
    {
        $task->setIsDone(!$task->isDone());

        $this->entityManager->flush();
    }

    public function deleteTask(Task $task): void
    {
        $this->entityManager->remove($task);
        $this->entityManager->flush();
    }
}
