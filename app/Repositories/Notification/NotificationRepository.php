<?php

declare(strict_types=1);

namespace App\Repositories\Notification;

use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use App\Repositories\Notification\Filters\NotificationFilter;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

final class NotificationRepository
{
    /**
     * @return Builder<Notification>
     */
    public function findByFilter(NotificationFilter $filter): Builder
    {
        return Notification::query()
            ->when(
                $filter->user_id !== null,
                static fn (Builder $query): Builder => $query->where('user_id', $filter->user_id)
            )
            ->when(
                $filter->status_const !== null,
                static fn (Builder $query): Builder => $query->where('status_const', $filter->status_const)
            )
            ->when(
                $filter->channel !== null,
                static fn (Builder $query): Builder => $query->where('channel', $filter->channel)
            )
            ->orderByDesc('id');
    }

    public function findByIdempotencyKey(int $userId, string $idempotencyKey): ?Notification
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    /**
     * Уведомления, которые слишком долго висят в обработке: воркер мог упасть или задача потеряться.
     *
     * @return Builder<Notification>
     */
    public function findStale(CarbonInterface $updatedBefore): Builder
    {
        return Notification::query()
            ->where('status_const', NotificationStatus::PENDING)
            ->where('updated_at', '<', $updatedBefore)
            ->orderBy('id');
    }
}
