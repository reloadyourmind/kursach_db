<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AssistanceProvidedRepository;
use App\Repository\CharityRepository;
use App\Repository\DonationRepository;
use App\Repository\ProjectRepository;

class StatsService
{
    public function __construct(
        private readonly CharityRepository $charityRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly DonationRepository $donationRepository,
        private readonly AssistanceProvidedRepository $assistanceProvidedRepository,
    ) {
    }

    /** @return array{charities: int, projects: int, donations: int, donations_total: float, assistance_total: float} */
    public function getHomepageStats(): array
    {
        return [
            'charities' => $this->charityRepository->count([]),
            'projects' => $this->projectRepository->countActive(),
            'donations' => $this->donationRepository->countCompleted(),
            'donations_total' => $this->donationRepository->sumCompletedAmount(),
            'assistance_total' => $this->assistanceProvidedRepository->sumAssistanceAmount(),
        ];
    }
}
