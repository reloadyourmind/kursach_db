<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CharityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CharityRepository::class)]
#[ORM\Table(name: 'charities')]
class Charity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(length: 50, unique: true)]
    private string $regNumber = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $foundationDate;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $contactInfo = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageName = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'manager_user_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
    private ?User $managerUser = null;

    /** @var Collection<int, Category> */
    #[ORM\ManyToMany(targetEntity: Category::class, inversedBy: 'charities')]
    #[ORM\JoinTable(name: 'charity_categories')]
    private Collection $categories;

    /** @var Collection<int, Donation> */
    #[ORM\OneToMany(mappedBy: 'charity', targetEntity: Donation::class)]
    private Collection $donations;

    /** @var Collection<int, Project> */
    #[ORM\OneToMany(mappedBy: 'charity', targetEntity: Project::class)]
    private Collection $projects;

    /** @var Collection<int, Event> */
    #[ORM\OneToMany(mappedBy: 'charity', targetEntity: Event::class)]
    private Collection $events;

    /** @var Collection<int, AssistanceProvided> */
    #[ORM\OneToMany(mappedBy: 'charity', targetEntity: AssistanceProvided::class)]
    private Collection $assistanceProvided;

    public function __construct()
    {
        $this->foundationDate = new \DateTimeImmutable();
        $this->categories = new ArrayCollection();
        $this->donations = new ArrayCollection();
        $this->projects = new ArrayCollection();
        $this->events = new ArrayCollection();
        $this->assistanceProvided = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getRegNumber(): string
    {
        return $this->regNumber;
    }

    public function setRegNumber(string $regNumber): static
    {
        $this->regNumber = $regNumber;

        return $this;
    }

    public function getFoundationDate(): \DateTimeImmutable
    {
        return $this->foundationDate;
    }

    public function setFoundationDate(\DateTimeImmutable $foundationDate): static
    {
        $this->foundationDate = $foundationDate;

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

    public function getContactInfo(): ?string
    {
        return $this->contactInfo;
    }

    public function setContactInfo(?string $contactInfo): static
    {
        $this->contactInfo = $contactInfo;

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

    public function getManagerUser(): ?User
    {
        return $this->managerUser;
    }

    public function setManagerUser(?User $managerUser): static
    {
        $this->managerUser = $managerUser;

        return $this;
    }

    /** @return Collection<int, Category> */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): static
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }

        return $this;
    }

    /** @return Collection<int, Donation> */
    public function getDonations(): Collection
    {
        return $this->donations;
    }

    /** @return Collection<int, Project> */
    public function getProjects(): Collection
    {
        return $this->projects;
    }

    /** @return Collection<int, Event> */
    public function getEvents(): Collection
    {
        return $this->events;
    }

    /** @return Collection<int, AssistanceProvided> */
    public function getAssistanceProvided(): Collection
    {
        return $this->assistanceProvided;
    }
}
