<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AssistanceProvidedRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AssistanceProvidedRepository::class)]
#[ORM\Table(name: 'assistance_provided')]
class AssistanceProvided
{
    public const TYPE_FINANCIAL = 'financial';
    public const TYPE_MATERIAL = 'material';
    public const TYPE_SERVICE = 'service';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'assistanceProvided')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Charity $charity = null;

    #[ORM\ManyToOne(inversedBy: 'assistanceReceived')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Beneficiary $beneficiary = null;

    #[ORM\ManyToOne(inversedBy: 'assistanceProvided')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Project $project = null;

    #[ORM\Column(length: 30)]
    private string $assistanceType = self::TYPE_FINANCIAL;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    private string $amountValue = '0.00';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dateProvided;

    public function __construct()
    {
        $this->dateProvided = new \DateTimeImmutable();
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

    public function getBeneficiary(): ?Beneficiary
    {
        return $this->beneficiary;
    }

    public function setBeneficiary(?Beneficiary $beneficiary): static
    {
        $this->beneficiary = $beneficiary;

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

    public function getAssistanceType(): string
    {
        return $this->assistanceType;
    }

    public function setAssistanceType(string $assistanceType): static
    {
        $this->assistanceType = $assistanceType;

        return $this;
    }

    public function getAmountValue(): string
    {
        return $this->amountValue;
    }

    public function setAmountValue(string $amountValue): static
    {
        $this->amountValue = $amountValue;

        return $this;
    }

    public function getDateProvided(): \DateTimeImmutable
    {
        return $this->dateProvided;
    }

    public function setDateProvided(\DateTimeImmutable $dateProvided): static
    {
        $this->dateProvided = $dateProvided;

        return $this;
    }
}
