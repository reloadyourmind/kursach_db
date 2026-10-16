<?php

declare(strict_types=1);

namespace App\Controller\Manager;

use App\Entity\Charity;
use App\Form\CharityFormType;
use App\Service\FileUploader;
use App\Service\ManagerCharityService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/charity')]
#[IsGranted('ROLE_MANAGER')]
class CharityController extends AbstractController
{
    #[Route('/edit', name: 'app_manager_charity_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        ManagerCharityService $managerCharityService,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $charity = $managerCharityService->requireManagedCharity($this->getUser());

        $form = $this->createForm(CharityFormType::class, $charity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $image = $form->get('image')->getData();
            if ($image instanceof UploadedFile) {
                $fileUploader->remove($charity->getImageName());
                $charity->setImageName($fileUploader->upload($image, 'charities'));
            }

            $entityManager->flush();
            $this->addFlash('success', 'Данные фонда обновлены.');

            return $this->redirectToRoute('app_manager_charity_edit');
        }

        return $this->render('manager/charity/form.html.twig', [
            'form' => $form,
            'charity' => $charity,
            'title' => 'Настройки фонда',
        ]);
    }
}
