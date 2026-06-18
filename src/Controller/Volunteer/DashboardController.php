<?php

declare(strict_types=1);

namespace App\Controller\Volunteer;

use App\Entity\Volunteer;
use App\Form\VolunteerRegistrationFormType;
use App\Repository\VolunteerAssignmentRepository;
use App\Service\VolunteerRegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    #[Route('/volunteer', name: 'app_volunteer_dashboard')]
    #[IsGranted('ROLE_VOLUNTEER')]
    public function index(VolunteerAssignmentRepository $assignmentRepository): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $volunteer = $user->getVolunteerProfile();
        $assignments = $volunteer
            ? $assignmentRepository->findBy(['volunteer' => $volunteer], ['startDate' => 'DESC'])
            : [];

        return $this->render('volunteer/dashboard/index.html.twig', [
            'volunteer' => $volunteer,
            'assignments' => $assignments,
        ]);
    }

    #[Route('/register/volunteer', name: 'app_register_volunteer')]
    public function register(
        Request $request,
        VolunteerRegistrationService $registrationService,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $volunteer = new Volunteer();
        $form = $this->createForm(VolunteerRegistrationFormType::class, $volunteer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $registrationService->register(
                    $volunteer,
                    (string) $form->get('username')->getData(),
                    (string) $form->get('plainPassword')->getData(),
                );
            } catch (BadRequestHttpException $exception) {
                $this->addFlash('error', $exception->getMessage());

                return $this->render('volunteer/register.html.twig', [
                    'registrationForm' => $form,
                ]);
            }

            $this->addFlash('success', 'Регистрация волонтёра успешна. Войдите в систему.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('volunteer/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
