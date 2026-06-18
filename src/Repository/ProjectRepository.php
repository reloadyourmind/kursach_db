<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Project> */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.status = :status')
            ->setParameter('status', Project::STATUS_ACTIVE)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return list<Project> */
    public function findActiveOrdered(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.status = :status')
            ->setParameter('status', Project::STATUS_ACTIVE)
            ->orderBy('p.currentBudget', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Project> */
    public function findAllWithCharity(): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('c')
            ->innerJoin('p.charity', 'c')
            ->orderBy('p.startDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Project> */
    public function findByFilters(?int $charityId = null, ?int $categoryId = null, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->addSelect('c')
            ->innerJoin('p.charity', 'c')
            ->orderBy('p.startDate', 'DESC');

        if ($charityId !== null) {
            $qb->andWhere('c.id = :charityId')->setParameter('charityId', $charityId);
        }

        if ($categoryId !== null) {
            $qb->innerJoin('c.categories', 'cat')
                ->andWhere('cat.id = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        if ($status !== null && $status !== '') {
            $qb->andWhere('p.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    public function findOneWithCharity(int $id): ?Project
    {
        return $this->createQueryBuilder('p')
            ->addSelect('c')
            ->innerJoin('p.charity', 'c')
            ->andWhere('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<Project> */
    public function findActiveByCharity(\App\Entity\Charity $charity): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.charity = :charity')
            ->andWhere('p.status = :status')
            ->setParameter('charity', $charity)
            ->setParameter('status', Project::STATUS_ACTIVE)
            ->orderBy('p.startDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Project> */
    public function findByCharityOrdered(\App\Entity\Charity $charity): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.charity = :charity')
            ->setParameter('charity', $charity)
            ->orderBy('p.currentBudget', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<array{label: string, value: int}> */
    public function countByStatusForCharity(\App\Entity\Charity $charity): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('p.status AS status, COUNT(p.id) AS cnt')
            ->andWhere('p.charity = :charity')
            ->setParameter('charity', $charity)
            ->groupBy('p.status')
            ->getQuery()
            ->getArrayResult();

        $labels = [
            Project::STATUS_ACTIVE => 'Активные',
            Project::STATUS_COMPLETED => 'Завершённые',
            Project::STATUS_ARCHIVED => 'Архивные',
        ];

        return array_map(
            static fn (array $row): array => [
                'label' => $labels[$row['status']] ?? $row['status'],
                'value' => (int) $row['cnt'],
            ],
            $rows
        );
    }
}
