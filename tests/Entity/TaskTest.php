<?php

namespace App\Tests\Entity;

use App\Entity\Task;
use PHPUnit\Framework\TestCase;

final class TaskTest extends TestCase
{
    public function testNewTaskIsNotDone(): void
    {
        // Arrange
        $task = new Task();

        // Act

        // Assert
        self::assertFalse($task->isDone());
    }
}
