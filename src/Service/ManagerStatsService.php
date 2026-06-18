<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Charity;
use App\Repository\AssistanceProvidedRepository;
use App\Repository\DonationRepository;
use App\Repository\ProjectRepository;
use Doctrine\DBAL\Connection;

class ManagerStatsService
{
    public function __construct(
        private readonly ProjectRepository $projectRepository,
        private readonly DonationRepository $donationRepository,
        private readonly AssistanceProvidedRepository $assistanceProvidedRepository,
        private readonly Connection $connection,
    ) {
    }

    /** @return array<string, mixed> */
    public function getDashboardData(Charity $charity): array
    {
        $activeProjects = $this->getActiveProjects($charity);
        $chartData = $this->getMonthlyChartData($charity);
        $monthlyDonations = $this->getCurrentMonthDonations($charity);

        return [
            'stats' => [
                'totalDonations' => $this->getTotalDonations($charity),
                'totalAssistance' => $this->getTotalAssistance($charity),
                'activeVolunteers' => $this->getActiveVolunteersCount($charity),
                'activeProjects' => count($activeProjects),
                'monthlyDonations' => $monthlyDonations,
            ],
            'chartData' => $chartData,
            'sparkline' => array_column($chartData, 'donations'),
            'projectStatus' => $this->getProjectStatusBreakdown($charity),
            'projectsTable' => $this->getProjectsProgressTable($charity),
            'activeProjects' => $activeProjects,
            'avgCompletion' => $this->getAverageCompletion($charity),
        ];
    }

    /** @return list<array{month: string, donations: float, assistance: float}> */
    public function getMonthlyChartData(Charity $charity, int $months = 6): array
    {
        $donations = $this->donationRepository->getMonthlyTotalsByCharity($charity, $months);
        $assistance = $this->donationRepository->getMonthlyAssistanceByCharity($charity, $months);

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

    /** @return list<\App\Entity\Project> */
    public function getActiveProjects(Charity $charity): array
    {
        return $this->projectRepository->findActiveByCharity($charity);
    }

    public function getActiveVolunteersCount(Charity $charity): int
    {
        return (int) $this->connection->fetchOne(
            'SELECT fn_get_active_volunteers_count(?)',
            [$charity->getId()]
        );
    }

    public function getTotalDonations(Charity $charity): float
    {
        return (float) $this->connection->fetchOne(
            'SELECT fn_get_total_donations(?)',
            [$charity->getId()]
        );
    }

    public function getTotalAssistance(Charity $charity): float
    {
        return $this->assistanceProvidedRepository->sumByCharity($charity);
    }

    public function getCurrentMonthDonations(Charity $charity): float
    {
        $month = (new \DateTimeImmutable())->format('Y-m');
        $data = $this->donationRepository->getMonthlyTotalsByCharity($charity, 1);

        return $data[$month] ?? 0.0;
    }

    /** @return list<array{label: string, value: int}> */
    public function getProjectStatusBreakdown(Charity $charity): array
    {
        return $this->projectRepository->countByStatusForCharity($charity);
    }

    /** @return list<array{name: string, percent: float, budget: string}> */
    public function getProjectsProgressTable(Charity $charity): array
    {
        $rows = [];
        foreach ($this->projectRepository->findByCharityOrdered($charity) as $project) {
            $rows[] = [
                'name' => $project->getName(),
                'percent' => $project->getCompletionPercent(),
                'budget' => $project->getCurrentBudget().' / '.$project->getTargetBudget(),
            ];
        }

        return array_slice($rows, 0, 5);
    }

    public function getAverageCompletion(Charity $charity): float
    {
        $projects = $this->projectRepository->findByCharityOrdered($charity);
        if ($projects === []) {
            return 0.0;
        }

        $sum = array_sum(array_map(static fn ($p) => $p->getCompletionPercent(), $projects));

        return round($sum / count($projects), 1);
    }
}
