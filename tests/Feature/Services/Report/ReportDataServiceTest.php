<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Report;

use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use App\Services\Report\ReportDataService;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class ReportDataServiceTest extends TestCase
{
    private ReportDataService $reportDataService;

    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reportDataService = $this->app->make(ReportDataService::class);

        $user = User::factory()->create();
        $this->report = Report::factory()->create([
            'user_id' => $user->id,
            'period_from' => now()->subDays(3)->startOfDay(),
            'period_to' => now()->startOfDay(),
        ]);

        Notification::factory()->count(3)->sent()->create([
            'user_id' => $user->id,
            'channel' => 'email',
            'created_at' => now()->subDay(),
        ]);
        Notification::factory()->count(2)->failed()->create([
            'user_id' => $user->id,
            'channel' => 'email',
            'created_at' => now()->subDay(),
        ]);
        Notification::factory()->sent()->create([
            'user_id' => $user->id,
            'channel' => 'telegram',
            'created_at' => now()->subDay(),
        ]);

        // За пределами периода и по другому пользователю — в отчёт не попадают
        Notification::factory()->failed()->create([
            'user_id' => $user->id,
            'channel' => 'email',
            'created_at' => now()->subMonth(),
        ]);
        Notification::factory()->failed()->create(['channel' => 'email', 'created_at' => now()->subDay()]);
    }

    #[Group('Service')]
    #[Group('Report')]
    public function testService(): void
    {
        $rows = $this->reportDataService->execute($this->report);

        $this->assertSame([
            ['channel' => 'email', 'total' => 5, 'failed' => 2],
            ['channel' => 'telegram', 'total' => 1, 'failed' => 0],
        ], $rows);
    }
}
