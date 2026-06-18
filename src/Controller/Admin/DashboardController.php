<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AdminDashboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'app_admin_dashboard')]
    public function index(AdminDashboardService $adminDashboardService): Response
    {
        return $this->render('admin/dashboard/index.html.twig', [
            'dashboard' => $adminDashboardService->getDashboardData(),
        ]);
    }
}
