<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\Table(name: 'projects')]
class Project
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ARCHIVED = 'archived';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'projects')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Charity $charity = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageName = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $startDate;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $targetBudget = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $currentBudget = '0.00';

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_ACTIVE;

    /** @var Collection<int, ProjectDonation> */
    #[ORM\OneToMany(mappedBy: 'project', targetEntity: ProjectDonation::class)]
    private Collection $projectDonations;

    /** @var Collection<int, VolunteerAssignment> */
    #[ORM\OneToMany(mappedBy: 'project', targetEntity: VolunteerAssignment::class)]
    private Collection $volunteerAssignments;

    /** @var Collection<int, AssistanceProvided> */
    #[ORM\OneToMany(mappedBy: 'project', targetEntity: AssistanceProvided::class)]
    private Collection $assistanceProvided;

    public function __construct()
    {
        $this->startDate = new \DateTimeImmutable();
        $this->projectDonations = new ArrayCollection();
        $this->volunteerAssignments = new ArrayCollection();
        $this->assistanceProvided = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getImageName(): ?string
    {
        return $this->imageName;
    }

    public function setImageName(?string $imageName): static
    {
        $this->imageName = $imageName;

        return $this;
    }

    public function getStartDate(): \DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeImmutable $startDate): static
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(?\DateTimeImmutable $endDate): static
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getTargetBudget(): string
    {
        return $this->targetBudget;
    }

    public function setTargetBudget(string $targetBudget): static
    {
        $this->targetBudget = $targetBudget;

        return $this;
    }

    public function getCurrentBudget(): string
    {
        return $this->currentBudget;
    }

    public function setCurrentBudget(string $currentBudget): static
    {
        $this->currentBudget = $currentBudget;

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

    public function getCompletionPercent(): float
    {
        $target = (float) $this->targetBudget;
        if ($target <= 0) {
            return 0.0;
        }

        return min(100.0, round(((float) $this->currentBudget / $target) * 100, 1));
    }

    /** @return Collection<int, ProjectDonation> */
    public function getProjectDonations(): Collection
    {
        return $this->projectDonations;
    }

    /** @return Collection<int, VolunteerAssignment> */
    public function getVolunteerAssignments(): Collection
    {
        return $this->volunteerAssignments;
    }

    /** @return Collection<int, AssistanceProvided> */
    public function getAssistanceProvided(): Collection
    {
        return $this->assistanceProvided;
    }
}
