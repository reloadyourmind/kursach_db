<?php

declare(strict_types=1);

namespace App\Controller\Manager;

use App\Entity\Project;
use App\Entity\User;
use App\Form\ProjectFormType;
use App\Service\FileUploader;
use App\Service\ManagerCharityService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/projects')]
#[IsGranted('ROLE_MANAGER')]
class ProjectController extends AbstractController
{
    #[Route('', name: 'app_manager_projects')]
    public function index(ManagerCharityService $managerCharityService): Response
    {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());

        return $this->render('manager/project/index.html.twig', [
            'charity' => $charity,
            'projects' => $charity->getProjects(),
        ]);
    }

    #[Route('/new', name: 'app_manager_project_new')]
    public function new(
        Request $request,
        ManagerCharityService $managerCharityService,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());
        $project = (new Project())->setCharity($charity);

        $form = $this->createForm(ProjectFormType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form->get('image')->getData(), $project, $fileUploader);

            $entityManager->persist($project);
            $entityManager->flush();
            $this->addFlash('success', 'Проект создан.');

            return $this->redirectToRoute('app_manager_projects');
        }

        return $this->render('manager/project/form.html.twig', [
            'form' => $form,
            'title' => 'Новый проект',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_manager_project_edit', requirements: ['id' => '\d+'])]
    public function edit(
        Project $project,
        Request $request,
        ManagerCharityService $managerCharityService,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());
        if ($project->getCharity()?->getId() !== $charity->getId()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(ProjectFormType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form->get('image')->getData(), $project, $fileUploader);

            $entityManager->flush();
            $this->addFlash('success', 'Проект обновлён.');

            return $this->redirectToRoute('app_manager_projects');
        }

        return $this->render('manager/project/form.html.twig', [
            'form' => $form,
            'title' => 'Редактирование проекта',
        ]);
    }

    #[Route('/{id}/delete', name: 'app_manager_project_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Project $project,
        Request $request,
        ManagerCharityService $managerCharityService,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());
        if ($project->getCharity()?->getId() !== $charity->getId()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete-project'.$project->getId(), (string) $request->request->get('_token'))) {
            $fileUploader->remove($project->getImageName());
            $entityManager->remove($project);
            $entityManager->flush();
            $this->addFlash('success', 'Проект удалён.');
        }

        return $this->redirectToRoute('app_manager_projects');
    }

    private function handleImageUpload(mixed $image, Project $project, FileUploader $fileUploader): void
    {
        if (!$image instanceof UploadedFile) {
            return;
        }

        $fileUploader->remove($project->getImageName());
        $project->setImageName($fileUploader->upload($image, 'projects'));
    }
}
