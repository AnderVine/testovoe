<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Exceptions\Notification\ChannelDeliveryException;
use App\Models\Notification;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Psr\Log\LoggerInterface;

/**
 * Заглушка отправки на email
 */
final class EmailChannel implements NotificationChannel
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly ConfigRepository $config,
    ) {}

    public function send(Notification $notification): void
    {
        if (mt_rand() / mt_getrandmax() < (float) $this->config->get('notification.stub_failure_rate')) {
            throw new ChannelDeliveryException('Почтовый сервер недоступен');
        }

        $this->logger->info('Уведомление отправлено на email', [
            'notification_id' => $notification->id,
            'user_id' => $notification->user_id,
        ]);
    }
}
