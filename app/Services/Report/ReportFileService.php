<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Models\Report;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Пишет отчёт в xlsx на диск отчётов
 */
final class ReportFileService
{
    public function __construct(
        private readonly FilesystemFactory $filesystemFactory,
        private readonly ConfigRepository $config,
    ) {}

    /**
     * Файл собирается во временной директории и переносится на своё место одной операцией,
     * поэтому недописанный отчёт снаружи не виден.
     *
     * @param  array<int, array{channel: string, total: int, failed: int}>  $rows
     * @return string путь к файлу на диске отчётов
     */
    public function execute(Report $report, array $rows): string
    {
        $disk = $this->getDisk();
        $temporaryPath = 'tmp/'.Str::uuid()->toString().'.xlsx';
        $disk->put($temporaryPath, '');

        try {
            $this->write($disk->path($temporaryPath), $report, $rows);

            $path = "report_{$report->id}.xlsx";
            $disk->move($temporaryPath, $path);

            return $path;
        } finally {
            $disk->delete($temporaryPath);
        }
    }

    public function getDisk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = $this->filesystemFactory->disk((string) $this->config->get('notification.report.disk'));

        return $disk;
    }

    /**
     * @param  array<int, array{channel: string, total: int, failed: int}>  $rows
     */
    private function write(string $path, Report $report, array $rows): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Уведомления');

        $sheet->fromArray([
            ['Пользователь', $report->user_id],
            ['Период', $report->period_from->format('d.m.Y').' — '.$report->period_to->format('d.m.Y')],
            [],
            ['Канал', 'Всего', 'Ошибок'],
        ], null, 'A1');

        $line = 5;
        foreach ($rows as $row) {
            $sheet->fromArray([$row['channel'], $row['total'], $row['failed']], null, 'A'.$line);
            $line++;
        }

        $sheet->getStyle('A4:C4')->getFont()->setBold(true);
        foreach (['A', 'B', 'C'] as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
    }
}
