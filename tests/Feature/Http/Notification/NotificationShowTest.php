<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Notification;

use App\Helpers\EnumHelper;
use App\Models\Enum\Notification\NotificationStatus;
use App\Models\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class NotificationShowTest extends TestCase
{
    private Notification $notification;

    protected function setUp(): void
    {
        parent::setUp();

        $this->notification = Notification::factory()->sent()->create();
    }

    #[Group('WebApi')]
    #[Group('Notification')]
    public function testShow(): void
    {
        // Статус отправленного уведомления
        $this->getJson("/api/notifications/{$this->notification->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->notification->id)
            ->assertJsonPath('data.status', EnumHelper::convertEnumToCode(NotificationStatus::SENT))
            ->assertJsonPath('data.status_label', NotificationStatus::SENT->label());

        // Несуществующее уведомление
        $this->getJson('/api/notifications/'.($this->notification->id + 100))->assertNotFound();
    }
}
