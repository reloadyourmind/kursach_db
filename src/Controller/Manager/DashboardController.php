<?php

declare(strict_types=1);

namespace App\Controller\Manager;

use App\Entity\User;
use App\Service\ManagerCharityService;
use App\Service\ManagerStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager')]
#[IsGranted('ROLE_MANAGER')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'app_manager_dashboard')]
    public function index(
        ManagerCharityService $managerCharityService,
        ManagerStatsService $managerStatsService,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $charity = $managerCharityService->getManagedCharity($user);

        if ($charity === null) {
            return $this->render('manager/dashboard/index.html.twig', [
                'charity' => null,
                'dashboard' => null,
            ]);
        }

        return $this->render('manager/dashboard/index.html.twig', [
            'charity' => $charity,
            'dashboard' => $managerStatsService->getDashboardData($charity),
        ]);
    }
}
