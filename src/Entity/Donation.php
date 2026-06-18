<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DonationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DonationRepository::class)]
#[ORM\Table(name: 'donations')]
class Donation
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'donations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Donor $donor = null;

    #[ORM\ManyToOne(inversedBy: 'donations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Charity $charity = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $amount = '0.00';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $donationDate;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $purpose = null;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_COMPLETED;

    /** @var Collection<int, ProjectDonation> */
    #[ORM\OneToMany(mappedBy: 'donation', targetEntity: ProjectDonation::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $projectDonations;

    public function __construct()
    {
        $this->donationDate = new \DateTimeImmutable();
        $this->projectDonations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDonor(): ?Donor
    {
        return $this->donor;
    }

    public function setDonor(?Donor $donor): static
    {
        $this->donor = $donor;

        return $this;
    }

    public function getCharity(): ?Charity
    {
        return $this->charity;
    }

    public function setCharity(?Charity $charity): static
    {
        $this->charity = $charity;

        return $this;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getDonationDate(): \DateTimeImmutable
    {
        return $this->donationDate;
    }

    public function setDonationDate(\DateTimeImmutable $donationDate): static
    {
        $this->donationDate = $donationDate;

        return $this;
    }

    public function getPurpose(): ?string
    {
        return $this->purpose;
    }

    public function setPurpose(?string $purpose): static
    {
        $this->purpose = $purpose;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    /** @return Collection<int, ProjectDonation> */
    public function getProjectDonations(): Collection
    {
        return $this->projectDonations;
    }

    public function addProjectDonation(ProjectDonation $projectDonation): static
    {
        if (!$this->projectDonations->contains($projectDonation)) {
            $this->projectDonations->add($projectDonation);
            $projectDonation->setDonation($this);
        }

        return $this;
    }
}
