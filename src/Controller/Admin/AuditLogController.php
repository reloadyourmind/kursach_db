<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Repository\AuditLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/audit-logs')]
#[IsGranted('ROLE_ADMIN')]
class AuditLogController extends AbstractController
{
    #[Route('', name: 'app_admin_audit_logs')]
    public function index(Request $request, AuditLogRepository $auditLogRepository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $result = $auditLogRepository->findPaginated($page, 20);
        $totalPages = (int) ceil($result['total'] / 20);

        return $this->render('admin/audit_log/index.html.twig', [
            'logs' => $result['items'],
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $result['total'],
        ]);
    }
}
