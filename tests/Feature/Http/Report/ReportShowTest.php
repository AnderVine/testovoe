<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Report;

use App\Helpers\EnumHelper;
use App\Models\Enum\Report\ReportStatus;
use App\Models\Report;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class ReportShowTest extends TestCase
{
    private Report $report;

    private Report $reportReady;

    protected function setUp(): void
    {
        parent::setUp();

        $this->report = Report::factory()->create();
        $this->reportReady = Report::factory()->ready('report_1.xlsx')->create();
    }

    #[Group('WebApi')]
    #[Group('Report')]
    public function testShow(): void
    {
        // Отчёт ещё готовится
        $this->getJson("/api/reports/{$this->report->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->report->id)
            ->assertJsonPath('data.status', EnumHelper::convertEnumToCode(ReportStatus::PENDING))
            ->assertJsonPath('data.completed_at', null);

        // Отчёт готов
        $this->getJson("/api/reports/{$this->reportReady->id}")
            ->assertOk()
            ->assertJsonPath('data.status', EnumHelper::convertEnumToCode(ReportStatus::READY))
            ->assertJsonPath('data.status_label', ReportStatus::READY->label())
            ->assertJsonPath('data.error', null);

        // Несуществующий отчёт
        $this->getJson('/api/reports/'.($this->reportReady->id + 100))->assertNotFound();
    }
}
