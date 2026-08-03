<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Report;

use App\Models\Report;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ReportDownloadTest extends TestCase
{
    private Report $reportReady;

    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('reports');
        Storage::disk('reports')->put('report_1.xlsx', 'xlsx');

        $this->reportReady = Report::factory()->ready('report_1.xlsx')->create();
        $this->report = Report::factory()->create();
    }

    #[Group('WebApi')]
    #[Group('Report')]
    public function testDownload(): void
    {
        // Готовый отчёт отдаётся файлом
        $this->get("/api/reports/{$this->reportReady->id}/download")
            ->assertOk()
            ->assertDownload("report_{$this->reportReady->id}.xlsx");

        // Отчёт ещё готовится
        $this->getJson("/api/reports/{$this->report->id}/download")
            ->assertStatus(Response::HTTP_CONFLICT);

        // Несуществующий отчёт
        $this->getJson('/api/reports/'.($this->report->id + 100).'/download')->assertNotFound();
    }
}
