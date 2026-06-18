<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Form\CharityFilterType;
use App\Repository\CategoryRepository;
use App\Repository\CharityRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CharityController extends AbstractController
{
    #[Route('/charities', name: 'app_charities')]
    public function list(Request $request, CharityRepository $charityRepository): Response
    {
        $form = $this->createForm(CharityFilterType::class);
        $form->handleRequest($request);

        $categoryId = null;
        $search = null;
        if ($form->isSubmitted()) {
            $category = $form->get('category')->getData();
            $categoryId = $category?->getId();
            $search = $form->get('search')->getData();
        }

        return $this->render('public/charity/list.html.twig', [
            'charities' => $charityRepository->findByFilters($categoryId, $search),
            'filterForm' => $form,
        ]);
    }

    #[Route('/charities/{id}', name: 'app_charity_show', requirements: ['id' => '\d+'])]
    public function show(int $id, CharityRepository $charityRepository): Response
    {
        $charity = $charityRepository->findOneWithDetails($id);
        if ($charity === null) {
            throw $this->createNotFoundException('Фонд не найден.');
        }

        return $this->render('public/charity/show.html.twig', [
            'charity' => $charity,
        ]);
    }
}
