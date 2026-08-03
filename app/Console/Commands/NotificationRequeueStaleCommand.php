<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\Notification\NotificationSendJob;
use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use App\Repositories\Notification\NotificationRepository;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Возвращает в очередь уведомления, зависшие в обработке
 */
class NotificationRequeueStaleCommand extends Command
{
    private const ERROR_MESSAGE = 'Попытки исчерпаны, результат отправки не получен';

    protected $signature = 'notifications:requeue-stale';

    protected $description = 'Повторно ставит в очередь уведомления, зависшие в статусе "в обработке"';

    public function handle(NotificationRepository $notificationRepository, ConfigRepository $config): int
    {
        $updatedBefore = now()->subMinutes((int) $config->get('notification.send.stale_after_minutes'));
        $attemptsMax = (int) $config->get('notification.send.tries');

        $requeued = 0;
        $failed = 0;

        foreach ($notificationRepository->findStale($updatedBefore)->lazyById() as $notification) {
            if ($notification->attempts >= $attemptsMax) {
                $this->markFailed($notification);
                $failed++;

                continue;
            }

            NotificationSendJob::dispatch($notification->id);
            $requeued++;
        }

        $this->info("Возвращено в очередь: {$requeued}, помечено ошибкой: {$failed}");

        return self::SUCCESS;
    }

    private function markFailed(Notification $notification): void
    {
        Notification::query()
            ->whereKey($notification->id)
            ->where('status_const', '!=', NotificationStatus::SENT->value)
            ->update([
                'status_const' => NotificationStatus::FAILED->value,
                'last_error' => $notification->last_error ?? self::ERROR_MESSAGE,
            ]);
    }
}
