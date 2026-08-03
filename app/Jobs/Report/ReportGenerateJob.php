<?php

declare(strict_types=1);

namespace App\Jobs\Report;

use App\Models\Enum\Report\ReportStatus;
use App\Models\Report;
use App\Services\Report\ReportDataService;
use App\Services\Report\ReportFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Генерация файла отчёта
 */
class ReportGenerateJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private readonly int $reportId)
    {
        $this->onQueue((string) config('notification.report.queue'));
    }

    public function tries(): int
    {
        return (int) config('notification.report.tries');
    }

    /**
     * @throws Throwable
     */
    public function handle(ReportDataService $reportDataService, ReportFileService $reportFileService): void
    {
        $report = Report::query()->find($this->reportId);

        if ($report === null || $report->status_const === ReportStatus::READY) {
            return;
        }

        $report->status_const = ReportStatus::PROCESSING;
        $report->saveOrFail();

        $report->file_path = $reportFileService->execute($report, $reportDataService->execute($report));
        $report->status_const = ReportStatus::READY;
        $report->completed_at = now();
        $report->error = null;
        $report->saveOrFail();
    }

    public function failed(Throwable $exception): void
    {
        Report::query()
            ->whereKey($this->reportId)
            ->where('status_const', '!=', ReportStatus::READY->value)
            ->update([
                'status_const' => ReportStatus::FAILED->value,
                'error' => $exception->getMessage(),
            ]);
    }
}
