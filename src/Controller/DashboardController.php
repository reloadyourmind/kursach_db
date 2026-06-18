<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\DonorCabinetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    #[IsGranted('ROLE_USER')]
    public function index(DonorCabinetService $donorCabinetService): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $donor = $donorCabinetService->findDonorForUser($user);

        return $this->render('dashboard/index.html.twig', [
            'donor' => $donor,
            'donations' => $donor !== null ? $donorCabinetService->getDonationHistory($donor) : [],
            'tier' => $donor !== null ? $donorCabinetService->getDonorTier($donor) : null,
            'totalDonated' => $donor !== null ? $donorCabinetService->getTotalDonated($donor) : 0,
        ]);
    }
}
