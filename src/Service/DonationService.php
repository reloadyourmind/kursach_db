<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Donation;
use App\Entity\Donor;
use App\Entity\Project;
use App\Entity\ProjectDonation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class DonationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function createForProject(
        Project $project,
        Donor $donor,
        string $amount,
        ?string $purpose = null,
    ): Donation {
        $donation = (new Donation())
            ->setDonor($donor)
            ->setCharity($project->getCharity())
            ->setAmount(number_format((float) $amount, 2, '.', ''))
            ->setDonationDate(new \DateTimeImmutable())
            ->setPurpose($purpose)
            ->setStatus(Donation::STATUS_COMPLETED);

        $projectDonation = (new ProjectDonation())
            ->setDonation($donation)
            ->setProject($project)
            ->setAmountAllocated($donation->getAmount());

        $donation->addProjectDonation($projectDonation);

        $this->entityManager->persist($donation);
        $this->entityManager->persist($projectDonation);
        $this->entityManager->flush();

        return $donation;
    }

    public function findOrCreateDonorForUser(User $user, string $firstName, string $lastName): Donor
    {
        $existing = $this->entityManager->getRepository(Donor::class)->findOneBy(['user' => $user]);
        if ($existing !== null) {
            return $existing;
        }

        $donor = (new Donor())
            ->setUser($user)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($user->getEmail())
            ->setType(Donor::TYPE_INDIVIDUAL);

        $this->entityManager->persist($donor);
        $this->entityManager->flush();

        return $donor;
    }

    public function createGuestDonor(
        string $type,
        string $firstName,
        string $lastName,
        string $email,
        ?string $phone = null,
    ): Donor {
        $donor = (new Donor())
            ->setType($type)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setEmail($email)
            ->setPhone($phone);

        $this->entityManager->persist($donor);
        $this->entityManager->flush();

        return $donor;
    }
}
