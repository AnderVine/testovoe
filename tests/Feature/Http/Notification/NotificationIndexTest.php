<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Models\Notification;
use App\Models\User;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class NotificationIndexTest extends TestCase
{
    private User $user;

    private Notification $notificationStranger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        Notification::factory()->count(2)->sent()->create(['user_id' => $this->user->id, 'channel' => 'email']);
        Notification::factory()->failed()->create(['user_id' => $this->user->id, 'channel' => 'email']);
        Notification::factory()->sent()->create(['user_id' => $this->user->id, 'channel' => 'telegram']);

        $this->notificationStranger = Notification::factory()->sent()->create(['channel' => 'email']);
    }

    #[Group('WebApi')]
    #[Group('Notification')]
    public function testIndex(): void
    {
        // Вся история получателя
        $response = $this->getJson("/api/notifications?user_id={$this->user->id}")
            ->assertOk()
            ->assertJsonCount(4, 'data');

        // Чужие уведомления в историю не попадают
        $this->assertNotContains($this->notificationStranger->id, $response->json('data.*.id'));

        // Фильтр по статусу и каналу сразу
        $this->getJson("/api/notifications?user_id={$this->user->id}&status=sent&channel=email")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Фильтр только по статусу
        $this->getJson("/api/notifications?user_id={$this->user->id}&status=failed")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.channel', 'email');

        // Фильтр только по каналу
        $this->getJson("/api/notifications?user_id={$this->user->id}&channel=telegram")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
