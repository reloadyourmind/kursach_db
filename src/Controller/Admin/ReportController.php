<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Service\BackupService;
use App\Service\ReportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class ReportController extends AbstractController
{
    #[Route('/reports', name: 'app_admin_reports')]
    public function index(Request $request, ReportService $reportService): Response
    {
        $year = $request->query->getInt('year', (int) date('Y'));
        $month = $request->query->getInt('month', (int) date('m'));

        $summary = $reportService->getMonthlyReportSummary($year, $month);

        return $this->render('admin/report/index.html.twig', [
            'summary' => $summary,
            'year' => $year,
            'month' => $month,
        ]);
    }

    #[Route('/report/export/excel', name: 'app_report_export_excel')]
    public function exportExcel(Request $request, ReportService $reportService): Response
    {
        $year = $request->query->getInt('year', (int) date('Y'));
        $month = $request->query->getInt('month', (int) date('m'));
        $rows = $reportService->getMonthlyReportRows($year, $month);
        $filepath = $reportService->exportToExcel($rows, sprintf('report_%d_%02d.xlsx', $year, $month));

        return $this->file($filepath, basename($filepath), ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }

    #[Route('/report/export/word', name: 'app_report_export_word')]
    public function exportWord(Request $request, ReportService $reportService): Response
    {
        $year = $request->query->getInt('year', (int) date('Y'));
        $month = $request->query->getInt('month', (int) date('m'));
        $rows = $reportService->getMonthlyReportRows($year, $month);
        $filepath = $reportService->exportToWord($rows, sprintf('report_%d_%02d.docx', $year, $month));

        return $this->file($filepath, basename($filepath), ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }
}
