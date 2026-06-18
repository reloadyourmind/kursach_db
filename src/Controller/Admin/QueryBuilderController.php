<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\DynamicQueryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/query-builder')]
#[IsGranted('ROLE_ADMIN')]
class QueryBuilderController extends AbstractController
{
    #[Route('', name: 'app_admin_query_builder')]
    public function index(DynamicQueryService $dynamicQueryService): Response
    {
        return $this->render('admin/query_builder/index.html.twig', [
            'tables' => $dynamicQueryService->getAllowedTables(),
        ]);
    }

    #[Route('/execute', name: 'app_admin_query_builder_execute', methods: ['POST'])]
    public function execute(Request $request, DynamicQueryService $dynamicQueryService): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'Некорректный JSON'], Response::HTTP_BAD_REQUEST);
        }

        try {
            if (isset($payload['sql']) && is_string($payload['sql'])) {
                $rows = $dynamicQueryService->executeRawSql($payload['sql']);
            } else {
                $rows = $dynamicQueryService->execute($payload);
            }
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json(['rows' => $rows]);
    }
}
