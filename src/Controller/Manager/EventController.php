<?php

declare(strict_types=1);

namespace App\Controller\Manager;

use App\Entity\Event;
use App\Form\EventFormType;
use App\Repository\EventRepository;
use App\Service\ManagerCharityService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/events')]
#[IsGranted('ROLE_MANAGER')]
class EventController extends AbstractController
{
    #[Route('', name: 'app_manager_events')]
    public function index(
        ManagerCharityService $managerCharityService,
        EventRepository $eventRepository,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());

        return $this->render('manager/event/index.html.twig', [
            'charity' => $charity,
            'events' => $eventRepository->findByCharity($charity),
        ]);
    }

    #[Route('/new', name: 'app_manager_event_new')]
    public function new(
        Request $request,
        ManagerCharityService $managerCharityService,
        EntityManagerInterface $entityManager,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());
        $event = (new Event())->setCharity($charity);

        $form = $this->createForm(EventFormType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($event);
            $entityManager->flush();
            $this->addFlash('success', 'Мероприятие создано.');

            return $this->redirectToRoute('app_manager_events');
        }

        return $this->render('manager/event/form.html.twig', [
            'form' => $form,
            'title' => 'Новое мероприятие',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_manager_event_edit', requirements: ['id' => '\d+'])]
    public function edit(
        Event $event,
        Request $request,
        ManagerCharityService $managerCharityService,
        EntityManagerInterface $entityManager,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());
        if ($event->getCharity()?->getId() !== $charity->getId()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(EventFormType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Мероприятие обновлено.');

            return $this->redirectToRoute('app_manager_events');
        }

        return $this->render('manager/event/form.html.twig', [
            'form' => $form,
            'title' => 'Редактирование мероприятия',
        ]);
    }

    #[Route('/{id}/delete', name: 'app_manager_event_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Event $event,
        Request $request,
        ManagerCharityService $managerCharityService,
        EntityManagerInterface $entityManager,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());
        if ($event->getCharity()?->getId() !== $charity->getId()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete-event'.$event->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($event);
            $entityManager->flush();
            $this->addFlash('success', 'Мероприятие удалено.');
        }

        return $this->redirectToRoute('app_manager_events');
    }
}
