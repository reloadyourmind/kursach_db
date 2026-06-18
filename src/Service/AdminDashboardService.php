<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AuditLogRepository;
use App\Repository\DonationRepository;
use App\Repository\UserRepository;
use Doctrine\DBAL\Connection;

class AdminDashboardService
{
    public function __construct(
        private readonly StatsService $statsService,
        private readonly DonationRepository $donationRepository,
        private readonly UserRepository $userRepository,
        private readonly AuditLogRepository $auditLogRepository,
        private readonly Connection $connection,
    ) {
    }

    /** @return array<string, mixed> */
    public function getDashboardData(): array
    {
        $homepageStats = $this->statsService->getHomepageStats();
        $chartData = $this->getSystemMonthlyChartData();
        $monthlyDonations = array_sum(array_column($chartData, 'donations'));

        return [
            'stats' => [
                'charities' => $homepageStats['charities'],
                'projects' => $homepageStats['projects'],
                'donations' => $homepageStats['donations'],
                'donationsTotal' => $homepageStats['donations_total'],
                'assistanceTotal' => $homepageStats['assistance_total'],
                'users' => $this->userRepository->count([]),
                'auditLogs' => $this->auditLogRepository->count([]),
                'monthlyDonations' => $monthlyDonations,
            ],
            'chartData' => $chartData,
            'sparkline' => array_column($chartData, 'donations'),
            'charityBreakdown' => $this->getTopCharitiesByDonations(),
            'recentAudit' => $this->auditLogRepository->findPaginated(1, 5)['items'],
            'avgCompletion' => $this->getSystemAverageCompletion(),
        ];
    }

    /** @return list<array{month: string, donations: float, assistance: float}> */
    public function getSystemMonthlyChartData(int $months = 6): array
    {
        $donations = $this->donationRepository->getMonthlyTotalsSystem($months);
        $assistance = $this->donationRepository->getMonthlyAssistanceSystem($months);

        $labels = [];
        for ($i = $months - 1; $i >= 0; --$i) {
            $labels[] = (new \DateTimeImmutable(sprintf('-%d months', $i)))->format('Y-m');
        }

        $data = [];
        foreach ($labels as $label) {
            $data[] = [
                'month' => $label,
                'donations' => $donations[$label] ?? 0.0,
                'assistance' => $assistance[$label] ?? 0.0,
            ];
        }

        return $data;
    }

    /** @return list<array{name: string, value: float}> */
    public function getTopCharitiesByDonations(int $limit = 5): array
    {
        $limit = max(1, min(100, $limit));

        $rows = $this->connection->fetchAllAssociative(
            sprintf(
                'SELECT c.name, COALESCE(SUM(d.amount), 0) AS total
                 FROM charities c
                 LEFT JOIN donations d ON d.charity_id = c.id AND d.status = \'completed\'
                 GROUP BY c.id, c.name
                 ORDER BY total DESC
                 LIMIT %d',
                $limit
            )
        );

        return array_map(
            static fn (array $row): array => ['name' => (string) $row['name'], 'value' => (float) $row['total']],
            $rows
        );
    }

    public function getSystemAverageCompletion(): float
    {
        $avg = $this->connection->fetchOne(
            'SELECT AVG(CASE WHEN target_budget > 0 THEN LEAST(100, current_budget / target_budget * 100) ELSE 0 END)
             FROM projects WHERE status = \'active\''
        );

        return round((float) ($avg ?? 0), 1);
    }
}
