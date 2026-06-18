<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Service\BackupService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/backups')]
#[IsGranted('ROLE_ADMIN')]
class BackupController extends AbstractController
{
    #[Route('', name: 'app_admin_backups')]
    public function index(BackupService $backupService): Response
    {
        return $this->render('admin/backup/index.html.twig', [
            'backups' => $backupService->listBackups(),
        ]);
    }

    #[Route('/create', name: 'app_admin_backup_create', methods: ['POST'])]
    public function create(Request $request, BackupService $backupService): Response
    {
        if (!$this->isCsrfTokenValid('create-backup', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $user = $this->getUser();
        $userId = $user instanceof User ? $user->getId() : null;

        try {
            $filename = $backupService->createBackup($userId);
            $this->addFlash('success', sprintf('Резервная копия создана: %s', $filename));
        } catch (\Throwable $exception) {
            $this->addFlash('danger', 'Ошибка создания резервной копии: '.$exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_backups');
    }

    #[Route('/restore', name: 'app_admin_backup_restore', methods: ['POST'])]
    public function restore(Request $request, BackupService $backupService): Response
    {
        $filename = (string) $request->request->get('filename');
        if (!$this->isCsrfTokenValid('restore-backup'.$filename, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $user = $this->getUser();
        $userId = $user instanceof User ? $user->getId() : null;

        try {
            $backupService->restoreBackup($filename, $userId);
            $this->addFlash('success', sprintf('База восстановлена из %s', $filename));
        } catch (\Throwable $exception) {
            $this->addFlash('danger', 'Ошибка восстановления: '.$exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_backups');
    }
}
