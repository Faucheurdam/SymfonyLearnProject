<?php

namespace App\Tests\Integration;

use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class KernelTest extends KernelTestCase
{
    public function testTaskRepositoryIsAvailable(): void
    {
        self::bootKernel();

        $repository = static::getContainer()->get(
            TaskRepository::class
        );

        self::assertInstanceOf(
            TaskRepository::class,
            $repository
        );
    }
}
