<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProjectDonationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectDonationRepository::class)]
#[ORM\Table(name: 'project_donations')]
class ProjectDonation
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'projectDonations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Donation $donation = null;

    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'projectDonations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Project $project = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $amountAllocated = '0.00';

    public function getDonation(): ?Donation
    {
        return $this->donation;
    }

    public function setDonation(?Donation $donation): static
    {
        $this->donation = $donation;

        return $this;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): static
    {
        $this->project = $project;

        return $this;
    }

    public function getAmountAllocated(): string
    {
        return $this->amountAllocated;
    }

    public function setAmountAllocated(string $amountAllocated): static
    {
        $this->amountAllocated = $amountAllocated;

        return $this;
    }
}
