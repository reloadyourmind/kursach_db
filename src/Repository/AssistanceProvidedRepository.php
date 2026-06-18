<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AssistanceProvided;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<AssistanceProvided> */
class AssistanceProvidedRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AssistanceProvided::class);
    }

    public function sumAssistanceAmount(): float
    {
        return (float) ($this->createQueryBuilder('a')
            ->select('COALESCE(SUM(a.amountValue), 0)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0);
    }

    public function sumByCharity(\App\Entity\Charity $charity): float
    {
        return (float) ($this->createQueryBuilder('a')
            ->select('COALESCE(SUM(a.amountValue), 0)')
            ->andWhere('a.charity = :charity')
            ->setParameter('charity', $charity)
            ->getQuery()
            ->getSingleScalarResult() ?? 0);
    }
}
