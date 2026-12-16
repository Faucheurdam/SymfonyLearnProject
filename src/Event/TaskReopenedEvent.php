<?php

namespace App\Event;

use App\Entity\Task;

final class TaskReopenedEvent
{
    public function __construct(
        private readonly Task $task,
    ) {
    }

    public function getTask(): Task
    {
        return $this->task;
    }
}
