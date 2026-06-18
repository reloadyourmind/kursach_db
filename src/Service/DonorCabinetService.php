<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Donor;
use App\Entity\User;
use App\Repository\DonationRepository;
use App\Repository\DonorRepository;
use Doctrine\DBAL\Connection;

class DonorCabinetService
{
    public function __construct(
        private readonly DonorRepository $donorRepository,
        private readonly DonationRepository $donationRepository,
        private readonly Connection $connection,
    ) {
    }

    public function findDonorForUser(User $user): ?Donor
    {
        return $this->donorRepository->findOneBy(['user' => $user])
            ?? $this->donorRepository->findOneBy(['email' => $user->getEmail()]);
    }

    /** @return list<\App\Entity\Donation> */
    public function getDonationHistory(Donor $donor): array
    {
        return $this->donationRepository->findByDonorOrdered($donor);
    }

    public function getDonorTier(Donor $donor): string
    {
        $tier = $this->connection->fetchOne(
            'SELECT fn_get_donor_tier(?)',
            [$donor->getId()]
        );

        return is_string($tier) ? $tier : 'Bronze';
    }

    public function getTotalDonated(Donor $donor): float
    {
        return $this->donationRepository->getTotalByDonor($donor);
    }
}
