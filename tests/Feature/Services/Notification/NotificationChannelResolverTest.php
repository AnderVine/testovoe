<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Notification;

use App\Exceptions\Notification\ChannelNotFoundException;
use App\Notifications\Channels\EmailChannel;
use App\Notifications\Channels\TelegramChannel;
use App\Services\Notification\NotificationChannelResolver;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\FailingChannel;
use Tests\TestCase;

class NotificationChannelResolverTest extends TestCase
{
    private NotificationChannelResolver $notificationChannelResolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->notificationChannelResolver = $this->app->make(NotificationChannelResolver::class);
    }

    #[Group('Service')]
    #[Group('Notification')]
    public function testService(): void
    {
        // Зарегистрированные каналы
        $this->assertSame(['email', 'telegram'], $this->notificationChannelResolver->getChannelKeys());
        $this->assertInstanceOf(EmailChannel::class, $this->notificationChannelResolver->resolve('email'));
        $this->assertInstanceOf(TelegramChannel::class, $this->notificationChannelResolver->resolve('telegram'));

        // Канал добавляется только конфигом, класс резолвера при этом не меняется
        config()->set('notification.channels.sms', FailingChannel::class);

        $this->assertContains('sms', $this->notificationChannelResolver->getChannelKeys());
        $this->assertInstanceOf(FailingChannel::class, $this->notificationChannelResolver->resolve('sms'));

        // Незарегистрированный канал
        $this->expectException(ChannelNotFoundException::class);

        $this->notificationChannelResolver->resolve('pigeon');
    }
}
