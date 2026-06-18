<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Генерация отчётов, вызов хранимых процедур и экспорт в Excel/Word.
 */
class ReportService
{
    public function __construct(
        private readonly Connection $connection,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    /**
     * @return list<array{charity_id: int, charity_name: string, total_donations: string, total_assistance: string}>
     */
    public function getMonthlyReportRows(int $year, int $month): array
    {
        $result = $this->connection->executeQuery(
            'CALL sp_generate_monthly_report(?, ?)',
            [$year, $month]
        );

        /** @var list<array{charity_id: int, charity_name: string, total_donations: string, total_assistance: string}> $rows */
        $rows = $result->fetchAllAssociative();

        return $rows;
    }

    /** @return array{year: int, month: int, total_donations: float, total_assistance: float, rows: list<array<string, mixed>>} */
    public function getMonthlyReportSummary(int $year, int $month): array
    {
        $rows = $this->getMonthlyReportRows($year, $month);

        $totalDonations = 0.0;
        $totalAssistance = 0.0;

        foreach ($rows as $row) {
            $totalDonations += (float) $row['total_donations'];
            $totalAssistance += (float) $row['total_assistance'];
        }

        return [
            'year' => $year,
            'month' => $month,
            'total_donations' => $totalDonations,
            'total_assistance' => $totalAssistance,
            'rows' => $rows,
        ];
    }

    /** @param list<array<string, mixed>> $rows */
    public function exportToExcel(array $rows, string $filename): string
    {
        $directory = $this->projectDir.'/var/exports';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create export directory');
        }

        $filepath = $directory.'/'.$filename;
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if ($rows === []) {
            $sheet->setCellValue('A1', 'Нет данных');
        } else {
            $headers = array_keys($rows[0]);
            foreach ($headers as $colIndex => $header) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIndex + 1).'1', $header);
            }
            foreach ($rows as $rowIndex => $row) {
                foreach ($headers as $colIndex => $header) {
                    $sheet->setCellValue(
                        Coordinate::stringFromColumnIndex($colIndex + 1).($rowIndex + 2),
                        $row[$header] ?? ''
                    );
                }
            }
        }

        (new Xlsx($spreadsheet))->save($filepath);

        return $filepath;
    }

    /** @param list<array<string, mixed>> $rows */
    public function exportToWord(array $rows, string $filename): string
    {
        $directory = $this->projectDir.'/var/exports';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create export directory');
        }

        $filepath = $directory.'/'.$filename;
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        if ($rows === []) {
            $section->addText('Нет данных');
        } else {
            $headers = array_keys($rows[0]);
            $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999']);
            $table->addRow();
            foreach ($headers as $header) {
                $table->addCell(2000)->addText((string) $header, ['bold' => true]);
            }
            foreach ($rows as $row) {
                $table->addRow();
                foreach ($headers as $header) {
                    $table->addCell(2000)->addText((string) ($row[$header] ?? ''));
                }
            }
        }

        IOFactory::createWriter($phpWord, 'Word2007')->save($filepath);

        return $filepath;
    }
}
