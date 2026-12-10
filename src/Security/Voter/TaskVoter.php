<?php

namespace App\Security\Voter;

use App\Entity\Task;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class TaskVoter extends Voter
{
    public const LIST = 'TASK_LIST';
    public const CREATE = 'TASK_CREATE';
    public const VIEW = 'TASK_VIEW';
    public const EDIT = 'TASK_EDIT';
    public const TOGGLE = 'TASK_TOGGLE';
    public const DELETE = 'TASK_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (in_array($attribute, [self::LIST, self::CREATE], true)) {
            return $subject === null;
        }

        return in_array($attribute, [self::VIEW, self::EDIT, self::TOGGLE, self::DELETE,], true)
            && $subject instanceof Task;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            $vote?->addReason(
                'Vous devez être connecté pour accéder aux tâches.'
            );

            return false;
        }

        switch ($attribute) {
            case self::LIST:
            case self::CREATE:
                return true;

            case self::VIEW:
            case self::EDIT:
            case self::TOGGLE:
            case self::DELETE:
                /** @var Task $subject */
                $ownerId = $subject->getOwner()?->getId();
                $userId = $user->getId();

                if (
                    $ownerId === null || $userId === null || $ownerId !== $userId
                ) {
                    $vote?->addReason(
                        'Vous ne pouvez pas accéder à cette tâche.'
                    );

                    return false;
                }

                return true;
        }

        return false;
    }
}