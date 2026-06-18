<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Entity\User;
use App\Form\DonationFormType;
use App\Form\ProjectFilterType;
use App\Repository\ProjectRepository;
use App\Service\DonationService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProjectController extends AbstractController
{
    #[Route('/projects', name: 'app_projects')]
    public function list(Request $request, ProjectRepository $projectRepository): Response
    {
        $form = $this->createForm(ProjectFilterType::class);
        $form->handleRequest($request);

        $charityId = null;
        $categoryId = null;
        $status = null;
        if ($form->isSubmitted()) {
            $charity = $form->get('charity')->getData();
            $category = $form->get('category')->getData();
            $charityId = $charity?->getId();
            $categoryId = $category?->getId();
            $status = $form->get('status')->getData();
        }

        return $this->render('public/project/list.html.twig', [
            'projects' => $projectRepository->findByFilters($charityId, $categoryId, $status),
            'filterForm' => $form,
        ]);
    }

    #[Route('/projects/{id}', name: 'app_project_show', requirements: ['id' => '\d+'])]
    public function show(int $id, ProjectRepository $projectRepository, Connection $connection): Response
    {
        $project = $projectRepository->findOneWithCharity($id);
        if ($project === null) {
            throw $this->createNotFoundException('Проект не найден.');
        }

        $completionPct = $connection->fetchOne(
            'SELECT fn_get_project_completion_pct(?)',
            [$project->getId()]
        );

        return $this->render('public/project/show.html.twig', [
            'project' => $project,
            'completionPct' => (float) $completionPct,
            'isActive' => (bool) $connection->fetchOne('SELECT fn_is_project_active(?)', [$project->getId()]),
        ]);
    }

    #[Route('/donate/{projectId}', name: 'app_donate', requirements: ['projectId' => '\d+'], methods: ['GET', 'POST'])]
    public function donate(
        int $projectId,
        Request $request,
        ProjectRepository $projectRepository,
        DonationService $donationService,
    ): Response {
        $project = $projectRepository->findOneWithCharity($projectId);
        if ($project === null) {
            throw $this->createNotFoundException('Проект не найден.');
        }

        if ($project->getStatus() !== \App\Entity\Project::STATUS_ACTIVE) {
            $this->addFlash('warning', 'Пожертвования принимаются только для активных проектов.');

            return $this->redirectToRoute('app_project_show', ['id' => $projectId]);
        }

        $user = $this->getUser();
        $isGuest = !$user instanceof User;

        $form = $this->createForm(DonationFormType::class, null, ['is_guest' => $isGuest]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $amount = $form->get('amount')->getData();
            $purpose = $form->get('purpose')->getData();

            if ($user instanceof User) {
                $donor = $donationService->findOrCreateDonorForUser(
                    $user,
                    $user->getUsername(),
                    ''
                );
            } else {
                $donor = $donationService->createGuestDonor(
                    (string) $form->get('donorType')->getData(),
                    (string) $form->get('firstName')->getData(),
                    (string) $form->get('lastName')->getData(),
                    (string) $form->get('email')->getData(),
                    $form->get('phone')->getData()
                );
            }

            $donationService->createForProject(
                $project,
                $donor,
                (string) $amount,
                $purpose
            );

            $this->addFlash('success', 'Спасибо! Ваше пожертвование успешно принято.');

            return $this->redirectToRoute('app_project_show', ['id' => $projectId]);
        }

        return $this->render('public/project/donate.html.twig', [
            'project' => $project,
            'form' => $form,
        ]);
    }
}
