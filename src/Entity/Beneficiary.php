<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\BeneficiaryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BeneficiaryRepository::class)]
#[ORM\Table(name: 'beneficiaries')]
class Beneficiary
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(length: 50)]
    private string $type = 'individual';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $contactInfo = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $needsDescription = null;

    /** @var Collection<int, AssistanceProvided> */
    #[ORM\OneToMany(mappedBy: 'beneficiary', targetEntity: AssistanceProvided::class)]
    private Collection $assistanceReceived;

    public function __construct()
    {
        $this->assistanceReceived = new ArrayCollection();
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

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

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

    public function getNeedsDescription(): ?string
    {
        return $this->needsDescription;
    }

    public function setNeedsDescription(?string $needsDescription): static
    {
        $this->needsDescription = $needsDescription;

        return $this;
    }

    /** @return Collection<int, AssistanceProvided> */
    public function getAssistanceReceived(): Collection
    {
        return $this->assistanceReceived;
    }
}
