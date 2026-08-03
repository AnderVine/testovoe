<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Exceptions\Notification\ChannelDeliveryException;
use App\Models\Notification;
use App\Notifications\Channels\NotificationChannel;

/**
 * Канал, который всегда падает
 */
class FailingChannel implements NotificationChannel
{
    public const ERROR_MESSAGE = 'Канал недоступен';

    public function send(Notification $notification): void
    {
        throw new ChannelDeliveryException(self::ERROR_MESSAGE);
    }
}
