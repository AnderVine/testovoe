<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Actions\Report\Dto\ReportCreateDto;
use App\Jobs\Report\ReportGenerateJob;
use App\Models\Enum\Report\ReportStatus;
use App\Models\Report;
use Illuminate\Database\DatabaseManager;
use Throwable;

/**
 * Создать отчёт и поставить его в очередь на генерацию
 */
final class ReportCreateAction
{
    public function __construct(private readonly DatabaseManager $databaseManager) {}

    /**
     * @throws Throwable
     */
    public function execute(ReportCreateDto $reportCreateDto): Report
    {
        return $this->databaseManager->transaction(function () use ($reportCreateDto): Report {
            $report = new Report();
            $report->user_id = $reportCreateDto->user_id;
            $report->period_from = $reportCreateDto->period_from;
            $report->period_to = $reportCreateDto->period_to;
            $report->status_const = ReportStatus::PENDING;
            $report->saveOrFail();

            ReportGenerateJob::dispatch($report->id)->afterCommit();

            return $report;
        });
    }
}
