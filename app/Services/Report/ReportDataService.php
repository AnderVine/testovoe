<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use App\Models\Report;

/**
 * Считает количество уведомлений и ошибок по каналам за период отчёта
 */
class ReportDataService
{
    /**
     * @return array<int, array{channel: string, total: int, failed: int}>
     */
    public function execute(Report $report): array
    {
        $rows = Notification::query()
            ->where('user_id', $report->user_id)
            ->whereBetween('created_at', [
                $report->period_from->copy()->startOfDay(),
                $report->period_to->copy()->endOfDay(),
            ])
            ->groupBy('channel')
            ->orderBy('channel')
            ->selectRaw('channel, count(*) as total, count(*) filter (where status_const = ?) as failed', [
                NotificationStatus::FAILED->value,
            ])
            ->get();

        return $rows
            ->map(static fn (Notification $row): array => [
                'channel' => (string) $row->channel,
                'total' => (int) $row->getAttribute('total'),
                'failed' => (int) $row->getAttribute('failed'),
            ])
            ->all();
    }
}
