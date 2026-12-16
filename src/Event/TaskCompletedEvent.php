<?php

namespace App\Event;

use App\Entity\Task;

final class TaskCompletedEvent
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
