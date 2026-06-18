<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Donation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Donation> */
class DonationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Donation::class);
    }

    public function countCompleted(): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.status = :status')
            ->setParameter('status', Donation::STATUS_COMPLETED)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumCompletedAmount(): float
    {
        return (float) ($this->createQueryBuilder('d')
            ->select('COALESCE(SUM(d.amount), 0)')
            ->andWhere('d.status = :status')
            ->setParameter('status', Donation::STATUS_COMPLETED)
            ->getQuery()
            ->getSingleScalarResult() ?? 0);
    }

    /** @return list<Donation> */
    public function findByDonorOrdered(\App\Entity\Donor $donor): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('c')
            ->innerJoin('d.charity', 'c')
            ->andWhere('d.donor = :donor')
            ->setParameter('donor', $donor)
            ->orderBy('d.donationDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getTotalByDonor(\App\Entity\Donor $donor): float
    {
        return (float) ($this->createQueryBuilder('d')
            ->select('COALESCE(SUM(d.amount), 0)')
            ->andWhere('d.donor = :donor')
            ->andWhere('d.status = :status')
            ->setParameter('donor', $donor)
            ->setParameter('status', Donation::STATUS_COMPLETED)
            ->getQuery()
            ->getSingleScalarResult() ?? 0);
    }

    /** @return array<string, float> */
    public function getMonthlyTotalsByCharity(\App\Entity\Charity $charity, int $months): array
    {
        $since = (new \DateTimeImmutable())->modify(sprintf('-%d months', $months - 1))->modify('first day of this month');

        $donations = $this->createQueryBuilder('d')
            ->andWhere('d.charity = :charity')
            ->andWhere('d.status = :status')
            ->andWhere('d.donationDate >= :since')
            ->setParameter('charity', $charity)
            ->setParameter('status', Donation::STATUS_COMPLETED)
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();

        $result = [];
        foreach ($donations as $donation) {
            $key = $donation->getDonationDate()->format('Y-m');
            $result[$key] = ($result[$key] ?? 0.0) + (float) $donation->getAmount();
        }

        return $result;
    }

    /** @return array<string, float> */
    public function getMonthlyAssistanceByCharity(\App\Entity\Charity $charity, int $months): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $since = (new \DateTimeImmutable())->modify(sprintf('-%d months', $months - 1))->modify('first day of this month');

        $rows = $conn->fetchAllAssociative(
            "SELECT DATE_FORMAT(date_provided, '%Y-%m') AS monthKey, COALESCE(SUM(amount_value), 0) AS total
             FROM assistance_provided
             WHERE charity_id = ? AND date_provided >= ?
             GROUP BY monthKey",
            [$charity->getId(), $since->format('Y-m-d')]
        );

        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row['monthKey']] = (float) $row['total'];
        }

        return $result;
    }

    /** @return array<string, float> */
    public function getMonthlyTotalsSystem(int $months): array
    {
        $since = (new \DateTimeImmutable())->modify(sprintf('-%d months', $months - 1))->modify('first day of this month');

        $donations = $this->createQueryBuilder('d')
            ->andWhere('d.status = :status')
            ->andWhere('d.donationDate >= :since')
            ->setParameter('status', Donation::STATUS_COMPLETED)
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();

        $result = [];
        foreach ($donations as $donation) {
            $key = $donation->getDonationDate()->format('Y-m');
            $result[$key] = ($result[$key] ?? 0.0) + (float) $donation->getAmount();
        }

        return $result;
    }

    /** @return array<string, float> */
    public function getMonthlyAssistanceSystem(int $months): array
    {
        $since = (new \DateTimeImmutable())->modify(sprintf('-%d months', $months - 1))->modify('first day of this month');
        $conn = $this->getEntityManager()->getConnection();

        $rows = $conn->fetchAllAssociative(
            "SELECT DATE_FORMAT(date_provided, '%Y-%m') AS monthKey, COALESCE(SUM(amount_value), 0) AS total
             FROM assistance_provided WHERE date_provided >= ? GROUP BY monthKey",
            [$since->format('Y-m-d')]
        );

        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row['monthKey']] = (float) $row['total'];
        }

        return $result;
    }
}
