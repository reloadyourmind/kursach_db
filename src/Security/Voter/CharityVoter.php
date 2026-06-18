<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Charity;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, Charity> */
class CharityVoter extends Voter
{
    public const VIEW = 'CHARITY_VIEW';
    public const MANAGE = 'CHARITY_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::MANAGE], true) && $subject instanceof Charity;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        if ($attribute === self::VIEW) {
            return true;
        }

        if ($attribute === self::MANAGE && in_array('ROLE_MANAGER', $user->getRoles(), true)) {
            return $subject->getManagerUser()?->getId() === $user->getId();
        }

        return false;
    }
}
