<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Jobs\Notification\NotificationSendJob;
use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class NotificationRequeueStaleCommandTest extends TestCase
{
    private int $attemptsMax;

    private Notification $notificationStale;

    private Notification $notificationExhausted;

    private Notification $notificationRetrying;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->attemptsMax = (int) config('notification.send.tries');

        // Висит в обработке час, попытки не исчерпаны
        $this->notificationStale = Notification::factory()->create([
            'updated_at' => now()->subHour(),
            'attempts' => 1,
        ]);

        // Попытки исчерпаны, но статус так и не сменился: задачу отбросили или воркер умер
        $this->notificationExhausted = Notification::factory()->create([
            'updated_at' => now()->subHour(),
            'attempts' => $this->attemptsMax,
        ]);

        // Ждёт очередной попытки прямо сейчас, трогать нельзя
        $this->notificationRetrying = Notification::factory()->create([
            'updated_at' => now(),
            'attempts' => 1,
        ]);

        Notification::factory()->sent()->create(['updated_at' => now()->subHour()]);
    }

    #[Group('Command')]
    #[Group('Notification')]
    public function testResolve(): void
    {
        $this->artisan('notifications:requeue-stale')->assertSuccessful();

        Queue::assertPushed(NotificationSendJob::class, 1);
        Queue::assertPushed(
            NotificationSendJob::class,
            fn (NotificationSendJob $job): bool => $job->getNotificationId() === $this->notificationStale->id
        );

        $this->notificationExhausted->refresh();
        $this->assertSame(NotificationStatus::FAILED, $this->notificationExhausted->status_const);
        $this->assertNotNull($this->notificationExhausted->last_error);

        $this->notificationRetrying->refresh();
        $this->assertSame(NotificationStatus::PENDING, $this->notificationRetrying->status_const);
    }
}
