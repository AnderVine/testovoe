<?php

declare(strict_types=1);

namespace App\Actions\Notification;

use App\Actions\Notification\Dto\NotificationCreateDto;
use App\Jobs\Notification\NotificationSendJob;
use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use App\Repositories\Notification\NotificationRepository;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

/**
 * Создать уведомление и поставить его в очередь на отправку
 */
final class NotificationCreateAction
{
    public function __construct(
        private readonly DatabaseManager $databaseManager,
        private readonly NotificationRepository $notificationRepository,
    ) {}

    /**
     * Повторный запрос с тем же ключом идемпотентности возвращает уже созданное уведомление.
     *
     * @throws Throwable
     */
    public function execute(NotificationCreateDto $notificationCreateDto): Notification
    {
        $notificationExisting = $this->findByIdempotencyKey($notificationCreateDto);
        if ($notificationExisting !== null) {
            return $notificationExisting;
        }

        try {
            return $this->create($notificationCreateDto);
        } catch (UniqueConstraintViolationException $exception) {
            // Два одновременных запроса с одним ключом: уведомление успел создать соседний процесс
            $notificationExisting = $this->findByIdempotencyKey($notificationCreateDto);
            if ($notificationExisting === null) {
                throw $exception;
            }

            return $notificationExisting;
        }
    }

    /**
     * @throws Throwable
     */
    private function create(NotificationCreateDto $notificationCreateDto): Notification
    {
        return $this->databaseManager->transaction(function () use ($notificationCreateDto): Notification {
            $notification = new Notification();
            $notification->user_id = $notificationCreateDto->user_id;
            $notification->channel = $notificationCreateDto->channel;
            $notification->message = $notificationCreateDto->message;
            $notification->status_const = NotificationStatus::PENDING;
            $notification->idempotency_key = $notificationCreateDto->idempotency_key;
            $notification->saveOrFail();

            NotificationSendJob::dispatch($notification->id)->afterCommit();

            return $notification;
        });
    }

    private function findByIdempotencyKey(NotificationCreateDto $notificationCreateDto): ?Notification
    {
        if ($notificationCreateDto->idempotency_key === null) {
            return null;
        }

        return $this->notificationRepository->findByIdempotencyKey(
            $notificationCreateDto->user_id,
            $notificationCreateDto->idempotency_key,
        );
    }
}
