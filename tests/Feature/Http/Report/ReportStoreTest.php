<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Report;

use App\Helpers\EnumHelper;
use App\Jobs\Report\ReportGenerateJob;
use App\Models\Enum\Report\ReportStatus;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class ReportStoreTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->user = User::factory()->create();
    }

    #[Group('WebApi')]
    #[Group('Report')]
    public function testStore(): void
    {
        // Отчёт принят в работу, готовится в фоне
        $this->postJson('/api/reports', [
            'user_id' => $this->user->id,
            'period_from' => '2026-07-01',
            'period_to' => '2026-07-31',
        ])
            ->assertAccepted()
            ->assertJsonPath('data.status', EnumHelper::convertEnumToCode(ReportStatus::PENDING))
            ->assertJsonPath('data.period_from', '2026-07-01')
            ->assertJsonPath('data.period_to', '2026-07-31');

        $this->assertDatabaseHas('reports', [
            'user_id' => $this->user->id,
            'status_const' => ReportStatus::PENDING->value,
        ]);

        Queue::assertPushed(ReportGenerateJob::class, 1);
    }
}
