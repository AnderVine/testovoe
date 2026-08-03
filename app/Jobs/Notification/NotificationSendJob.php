<?php

declare(strict_types=1);

namespace App\Jobs\Notification;

use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use App\Services\Notification\NotificationChannelResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Отправка уведомления в канал. Неудачная попытка возвращает задачу в очередь,
 * после исчерпания попыток уведомление переходит в статус "ошибка".
 */
class NotificationSendJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 60;

    public function __construct(private readonly int $notificationId)
    {
        $this->onQueue((string) config('notification.send.queue'));
    }

    /**
     * Одно уведомление обрабатывается только одним воркером. Дубль задачи отбрасываем, а не возвращаем
     * в очередь: возврат съедает попытку из tries, а зависшее уведомление и так подберёт requeue-stale.
     *
     * @return object[]
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping((string) $this->notificationId))
                ->expireAfter($this->timeout + 30)
                ->dontRelease(),
        ];
    }

    public function getNotificationId(): int
    {
        return $this->notificationId;
    }

    public function tries(): int
    {
        return (int) config('notification.send.tries');
    }

    /**
     * @return int[]
     */
    public function backoff(): array
    {
        /** @var int[] $backoff */
        $backoff = config('notification.send.backoff');

        return $backoff;
    }

    /**
     * @throws Throwable
     */
    public function handle(NotificationChannelResolver $notificationChannelResolver): void
    {
        $notification = Notification::query()->find($this->notificationId);

        // Задача могла продублироваться, повторно отправлять уже доставленное уведомление не нужно
        if ($notification === null || $notification->status_const === NotificationStatus::SENT) {
            return;
        }

        $notification->increment('attempts');

        try {
            $notificationChannelResolver->resolve($notification->channel)->send($notification);
        } catch (Throwable $exception) {
            $notification->last_error = $exception->getMessage();
            $notification->saveOrFail();

            throw $exception;
        }

        $notification->status_const = NotificationStatus::SENT;
        $notification->sent_at = now();
        $notification->last_error = null;
        $notification->saveOrFail();
    }

    public function failed(Throwable $exception): void
    {
        Notification::query()
            ->whereKey($this->notificationId)
            ->where('status_const', '!=', NotificationStatus::SENT->value)
            ->update([
                'status_const' => NotificationStatus::FAILED->value,
                'last_error' => $exception->getMessage(),
            ]);
    }
}
