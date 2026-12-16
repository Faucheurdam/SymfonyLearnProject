<?php

namespace App\Tests\Integration\EventSubscriber;

use App\Event\TaskCreatedEvent;
use App\Event\TaskCompletedEvent;
use App\Event\TaskReopenedEvent;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use App\EventSubscriber\TaskActivitySubscriber;

final class TaskActivitySubscriberTest extends KernelTestCase
{
    #[DataProvider('eventProvider')]
    public function testEventHasListeners(string $eventClass): void
    {
        // Arrange
        self::bootKernel();

        $eventDispatcher = static::getContainer()->get(
            EventDispatcherInterface::class
        );

        // Act

        // Assert
        self::assertTrue(
            $eventDispatcher->hasListeners($eventClass)
        );
    }

    #[DataProvider('subscriberProvider')]
    public function testSubscriberIsRegistered(string $eventClass,string $expectedMethod): void
    {
        // Arrange
        self::bootKernel();

        $eventDispatcher = static::getContainer()->get(
            EventDispatcherInterface::class
        );

        $listeners = $eventDispatcher->getListeners($eventClass);

        $found = false;

        // Act

        // Assert
        foreach ($listeners as $listener) {
            if (is_array($listener)) {
                if ($listener[0] instanceof TaskActivitySubscriber) {
                    if ($listener[1] === $expectedMethod) {
                        $found = true;
                        break;
                    }
                }
            }
        }

        self::assertTrue($found);
    }

    public static function eventProvider(): iterable
    {
        yield 'Tâche créée' => [TaskCreatedEvent::class];
        yield 'Tâche terminée' => [TaskCompletedEvent::class];
        yield 'Tâche réouverte' => [TaskReopenedEvent::class];
    }

    public static function subscriberProvider(): iterable
    {
        yield 'Tâche créée' => [TaskCreatedEvent::class, 'onTaskCreated'];
        yield 'Tâche terminée' => [TaskCompletedEvent::class, 'onTaskCompleted'];
        yield 'Tâche réouverte' => [TaskReopenedEvent::class, 'onTaskReopened'];
    }
}
