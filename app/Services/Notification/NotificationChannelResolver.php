<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Exceptions\Notification\ChannelNotFoundException;
use App\Notifications\Channels\NotificationChannel;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;

/**
 * Отдаёт реализацию канала по его ключу из конфига
 */
final class NotificationChannelResolver
{
    public function __construct(
        private readonly Container $container,
        private readonly ConfigRepository $config,
    ) {}

    /**
     * @return string[]
     */
    public function getChannelKeys(): array
    {
        return array_keys($this->getChannelMap());
    }

    public function resolve(string $channel): NotificationChannel
    {
        $channelMap = $this->getChannelMap();

        if (! array_key_exists($channel, $channelMap)) {
            throw new ChannelNotFoundException("Канал уведомлений \"{$channel}\" не зарегистрирован");
        }

        $instance = $this->container->make($channelMap[$channel]);

        if (! $instance instanceof NotificationChannel) {
            throw new ChannelNotFoundException("Канал уведомлений \"{$channel}\" не реализует NotificationChannel");
        }

        return $instance;
    }

    /**
     * @return array<string, class-string>
     */
    private function getChannelMap(): array
    {
        /** @var array<string, class-string> $channelMap */
        $channelMap = $this->config->get('notification.channels', []);

        return $channelMap;
    }
}
