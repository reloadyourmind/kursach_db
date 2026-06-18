<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Charity;
use App\Entity\User;
use App\Repository\CharityRepository;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class ManagerCharityService
{
    public function __construct(
        private readonly CharityRepository $charityRepository,
    ) {
    }

    public function getManagedCharity(User $user): ?Charity
    {
        return $this->charityRepository->findOneBy(['managerUser' => $user]);
    }

    public function requireManagedCharity(User $user): Charity
    {
        $charity = $this->getManagedCharity($user);
        if ($charity === null) {
            throw new AccessDeniedException('Менеджер не привязан к благотворительному фонду.');
        }

        return $charity;
    }
}
