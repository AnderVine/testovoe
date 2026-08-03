<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Helpers\EnumHelper;
use App\Jobs\Notification\NotificationSendJob;
use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class NotificationStoreTest extends TestCase
{
    private const IDEMPOTENCY_KEY = 'ff6b8c1e-6c1a-4f5f-9d0a-2f5f0c1e6b8c';

    private User $user;

    /**
     * @var array<string, mixed>
     */
    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->user = User::factory()->create();
        $this->payload = [
            'user_id' => $this->user->id,
            'channel' => 'telegram',
            'message' => 'Заказ собран',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ТЕСТЫ
    |--------------------------------------------------------------------------
    */

    #[Group('WebApi')]
    #[Group('Notification')]
    public function testStore(): void
    {
        $this->checkStore();
        $this->checkIdempotency();
        $this->checkWithoutIdempotencyKey();
        $this->checkValidationMessages();
    }

    /*
    |--------------------------------------------------------------------------
    | ХЕЛПЕРЫ
    |--------------------------------------------------------------------------
    */

    private function checkStore(): void
    {
        $this->postJson('/api/notifications', $this->payload)
            ->assertCreated()
            ->assertJsonPath('data.status', EnumHelper::convertEnumToCode(NotificationStatus::PENDING))
            ->assertJsonPath('data.channel', 'telegram')
            ->assertJsonPath('data.message', 'Заказ собран')
            ->assertJsonPath('data.attempts', 0);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->user->id,
            'channel' => 'telegram',
            'status_const' => NotificationStatus::PENDING->value,
        ]);

        Queue::assertPushed(NotificationSendJob::class, 1);
    }

    /**
     * Повтор запроса с тем же ключом не создаёт второе уведомление
     */
    private function checkIdempotency(): void
    {
        $headers = ['Idempotency-Key' => self::IDEMPOTENCY_KEY];

        $first = $this->postJson('/api/notifications', $this->payload, $headers)->assertCreated();
        $second = $this->postJson('/api/notifications', $this->payload, $headers)->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(2, Notification::query()->count());

        // Задача поставлена только на создание, повтор её не ставит
        Queue::assertPushed(NotificationSendJob::class, 2);

        // Другой ключ — новое уведомление
        $this->postJson('/api/notifications', $this->payload, ['Idempotency-Key' => 'другой ключ'])
            ->assertCreated();

        $this->assertSame(3, Notification::query()->count());
    }

    /**
     * Без ключа идемпотентности одинаковые запросы создают разные уведомления
     */
    private function checkWithoutIdempotencyKey(): void
    {
        $headers = ['Idempotency-Key' => ''];

        $this->postJson('/api/notifications', $this->payload)->assertCreated();
        $this->postJson('/api/notifications', $this->payload, $headers)->assertCreated();
        $this->postJson('/api/notifications', $this->payload, $headers)->assertCreated();

        $this->assertSame(6, Notification::query()->count());
    }

    private function checkValidationMessages(): void
    {
        $this->postJson('/api/notifications', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.user_id.0', 'Поле получатель обязательно для заполнения.');
    }
}
