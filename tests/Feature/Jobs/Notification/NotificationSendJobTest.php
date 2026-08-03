<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs\Notification;

use App\Exceptions\Notification\ChannelDeliveryException;
use App\Jobs\Notification\NotificationSendJob;
use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\FailingChannel;
use Tests\TestCase;

class NotificationSendJobTest extends TestCase
{
    private Notification $notification;

    private Notification $notificationPending;

    private Notification $notificationExhausted;

    protected function setUp(): void
    {
        parent::setUp();

        $this->notification = Notification::factory()->create(['channel' => 'email']);
        $this->notificationPending = Notification::factory()->create(['channel' => 'email']);

        // Попытки исчерпаны, очередь вызывает failed()
        $this->notificationExhausted = Notification::factory()->create(['attempts' => 5]);
    }

    /*
    |--------------------------------------------------------------------------
    | ТЕСТЫ
    |--------------------------------------------------------------------------
    */

    #[Group('Job')]
    #[Group('Notification')]
    public function testJob(): void
    {
        $this->checkSend();
        $this->checkMiddleware();

        // Дальше канал всегда падает: так видно и пропуск отправленного, и обработку ошибки
        config()->set('notification.channels.email', FailingChannel::class);

        $this->checkSkipSent();
        $this->checkChannelError();
        $this->checkFailed();
    }

    /*
    |--------------------------------------------------------------------------
    | ХЕЛПЕРЫ
    |--------------------------------------------------------------------------
    */

    private function checkSend(): void
    {
        $this->app->call([new NotificationSendJob($this->notification->id), 'handle']);

        $this->notification->refresh();
        $this->assertSame(NotificationStatus::SENT, $this->notification->status_const);
        $this->assertSame(1, $this->notification->attempts);
        $this->assertNotNull($this->notification->sent_at);
        $this->assertNull($this->notification->last_error);
    }

    /**
     * Дубль задачи не должен обрабатываться параллельно с оригиналом
     */
    private function checkMiddleware(): void
    {
        $middleware = (new NotificationSendJob($this->notification->id))->middleware();

        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
        $this->assertSame((string) $this->notification->id, $middleware[0]->key);
        $this->assertNull($middleware[0]->releaseAfter);
    }

    /**
     * Дубль задачи не должен отправлять уведомление второй раз
     */
    private function checkSkipSent(): void
    {
        $sentAt = $this->notification->sent_at;

        $this->app->call([new NotificationSendJob($this->notification->id), 'handle']);

        $this->notification->refresh();
        $this->assertSame(NotificationStatus::SENT, $this->notification->status_const);
        $this->assertSame(1, $this->notification->attempts);
        $this->assertEquals($sentAt, $this->notification->sent_at);
    }

    private function checkChannelError(): void
    {
        try {
            $this->app->call([new NotificationSendJob($this->notificationPending->id), 'handle']);
            $this->fail('Ожидалось исключение канала');
        } catch (ChannelDeliveryException) {
            // Задача должна упасть, чтобы очередь повторила попытку
        }

        $this->notificationPending->refresh();
        $this->assertSame(NotificationStatus::PENDING, $this->notificationPending->status_const);
        $this->assertSame(1, $this->notificationPending->attempts);
        $this->assertSame(FailingChannel::ERROR_MESSAGE, $this->notificationPending->last_error);
    }

    private function checkFailed(): void
    {
        (new NotificationSendJob($this->notificationExhausted->id))
            ->failed(new ChannelDeliveryException(FailingChannel::ERROR_MESSAGE));

        $this->notificationExhausted->refresh();
        $this->assertSame(NotificationStatus::FAILED, $this->notificationExhausted->status_const);
        $this->assertSame(FailingChannel::ERROR_MESSAGE, $this->notificationExhausted->last_error);

        // Уже отправленное уведомление ошибкой не помечается
        (new NotificationSendJob($this->notification->id))
            ->failed(new ChannelDeliveryException(FailingChannel::ERROR_MESSAGE));

        $this->notification->refresh();
        $this->assertSame(NotificationStatus::SENT, $this->notification->status_const);
    }
}
