<?php

declare(strict_types=1);

namespace App\Controller\Manager;

use App\Entity\Volunteer;
use App\Form\VolunteerFormType;
use App\Repository\VolunteerRepository;
use App\Service\ManagerCharityService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/volunteers')]
#[IsGranted('ROLE_MANAGER')]
class VolunteerController extends AbstractController
{
    #[Route('', name: 'app_manager_volunteers')]
    public function index(
        ManagerCharityService $managerCharityService,
        VolunteerRepository $volunteerRepository,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());

        return $this->render('manager/volunteer/index.html.twig', [
            'charity' => $charity,
            'volunteers' => $volunteerRepository->findAllOrdered(),
        ]);
    }

    #[Route('/new', name: 'app_manager_volunteer_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $volunteer = new Volunteer();
        $form = $this->createForm(VolunteerFormType::class, $volunteer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($volunteer);
            $entityManager->flush();
            $this->addFlash('success', 'Волонтёр добавлен.');

            return $this->redirectToRoute('app_manager_volunteers');
        }

        return $this->render('manager/volunteer/form.html.twig', [
            'form' => $form,
            'title' => 'Новый волонтёр',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_manager_volunteer_edit', requirements: ['id' => '\d+'])]
    public function edit(
        Volunteer $volunteer,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $form = $this->createForm(VolunteerFormType::class, $volunteer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Данные волонтёра обновлены.');

            return $this->redirectToRoute('app_manager_volunteers');
        }

        return $this->render('manager/volunteer/form.html.twig', [
            'form' => $form,
            'title' => 'Редактирование волонтёра',
        ]);
    }

    #[Route('/{id}/delete', name: 'app_manager_volunteer_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Volunteer $volunteer,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($this->isCsrfTokenValid('delete-volunteer'.$volunteer->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($volunteer);
            $entityManager->flush();
            $this->addFlash('success', 'Волонтёр удалён.');
        }

        return $this->redirectToRoute('app_manager_volunteers');
    }
}
