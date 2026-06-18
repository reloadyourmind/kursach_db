<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Repository\CharityRepository;
use App\Repository\ProjectRepository;
use App\Service\StatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        StatsService $statsService,
        ProjectRepository $projectRepository,
    ): Response {
        return $this->render('public/home/index.html.twig', [
            'stats' => $statsService->getHomepageStats(),
            'popularProjects' => $projectRepository->findActiveOrdered(),
        ]);
    }
}
