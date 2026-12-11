<?php

namespace App\Tests\Security\Voter;

use App\Entity\Task;
use App\Entity\User;
use App\Security\Voter\TaskVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use PHPUnit\Framework\Attributes\DataProvider;

final class TaskVoterTest extends TestCase
{
    #[DataProvider('globalPermissionProvider')]
    public function testGlobalPermission(string $attribute, bool $authenticated, int $expectedVote): void {
        // Arrange
        $user = $authenticated ? new User() : null;

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $voter = new TaskVoter();

        // Act
        $result = $voter->vote(
            $token,
            null,
            [$attribute]
        );

        // Assert
        self::assertSame($expectedVote, $result);
    }

    #[DataProvider('taskPermissionProvider')]
    public function testTaskPermission(string $attribute, ?int $ownerId, ?int $userId, int $expectedVote): void
    {
        // Arrange
        $user = $this->createStub(User::class);
        $user->method('getId')->willReturn($userId);

        $owner = $this->createStub(User::class);
        $owner->method('getId')->willReturn($ownerId);

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $task = new Task();
        $task->setOwner($owner);

        $voter = new TaskVoter();

        // Act
        $result = $voter->vote(
            $token,
            $task,
            [$attribute]
        );

        // Assert
        self::assertSame($expectedVote,$result);
    }

    public function testAnonymousUserCannotAccessTask(): void
    {
        // Arrange
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn(null);

        $owner = $this->createStub(User::class);
        $owner->method('getId')->willReturn(1);

        $task = new Task();
        $task->setOwner($owner);

        $voter = new TaskVoter();

        // Act
        $result = $voter->vote(
            $token,
            $task,
            [TaskVoter::VIEW]
        );

        // Assert
        self::assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    public function testTaskWithoutOwner(): void
    {
        // Arrange
        $user = $this->createStub(User::class);
        $user->method('getId')->willReturn(1);

        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        $task = new Task();
        $task->setOwner(null);

        $voter = new TaskVoter();

        // Act
        $result = $voter->vote(
            $token,
            $task,
            [TaskVoter::VIEW]
        );

        // Assert
        self::assertSame(VoterInterface::ACCESS_DENIED, $result);
    }

    #[DataProvider('abstentionProvider')]
    public function testAbstention(string $attribute, mixed $subject): void {
        // Arrange
        $token = $this->createStub(TokenInterface::class);
        $voter = new TaskVoter();

        // Act
        $result = $voter->vote(
            $token,
            $subject,
            [$attribute]
        );

        // Assert
        self::assertSame(
            VoterInterface::ACCESS_ABSTAIN,
            $result
        );
    }

    public static function globalPermissionProvider(): iterable
    {
        $attributes = [
            TaskVoter::LIST,
            TaskVoter::CREATE,
        ];

        foreach ($attributes as $attribute) {
            yield $attribute . ' - Utilisateur connecté' => [
                $attribute, true, VoterInterface::ACCESS_GRANTED
            ];

            yield $attribute . ' - Utilisateur non connecté' => [
                $attribute, false, VoterInterface::ACCESS_DENIED
            ];
        }
    }

    public static function taskPermissionProvider(): iterable
    {
        $attributes = [
            TaskVoter::VIEW,
            TaskVoter::EDIT,
            TaskVoter::TOGGLE,
            TaskVoter::DELETE,
        ];

        foreach ($attributes as $attribute) {
            yield $attribute . ' - Propriétaire de la tâche' => [
                $attribute, 1, 1, VoterInterface::ACCESS_GRANTED
            ];

            yield $attribute . ' - Autre utilisateur' => [
                $attribute, 1, 2, VoterInterface::ACCESS_DENIED
            ];

            yield $attribute . ' - Propriétaire sans identifiant' => [
                $attribute, null, 1, VoterInterface::ACCESS_DENIED
            ];

            yield $attribute . ' - Utilisateur sans identifiant' => [
                $attribute, 1, null, VoterInterface::ACCESS_DENIED
            ];

            yield $attribute . ' - Deux identifiants null' => [
                $attribute, null, null, VoterInterface::ACCESS_DENIED
            ];
        }
    }

    public static function abstentionProvider(): iterable
    {
        yield 'Permission inconnue' => [
            'TASK_UNKNOWN',
            new Task(),
        ];

        yield 'VIEW - Sujet null' => [
            TaskVoter::VIEW,
            null,
        ];

        yield 'VIEW - Sujet incompatible' => [
            TaskVoter::VIEW,
            new User(),
        ];

        yield 'LIST - Sujet non null' => [
            TaskVoter::LIST,
            new Task(),
        ];

        yield 'CREATE - Sujet non null' => [
            TaskVoter::CREATE,
            new Task(),
        ];
    }
}