<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs\Report;

use App\Jobs\Report\ReportGenerateJob;
use App\Models\Enum\Report\ReportStatus;
use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;
use Throwable;

class ReportGenerateJobTest extends TestCase
{
    private Report $report;

    private Report $reportBrokenDisk;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('reports');

        $user = User::factory()->create();
        Notification::factory()->count(2)->sent()->create(['user_id' => $user->id, 'channel' => 'email']);

        $this->report = Report::factory()->create(['user_id' => $user->id]);
        $this->reportBrokenDisk = Report::factory()->create(['user_id' => $user->id]);

        // Файл с прошлой генерации: новый отчёт должен встать на его место
        Storage::disk('reports')->put("report_{$this->report->id}.xlsx", 'прошлый отчёт');
    }

    /*
    |--------------------------------------------------------------------------
    | ТЕСТЫ
    |--------------------------------------------------------------------------
    */

    #[Group('Job')]
    #[Group('Report')]
    public function testJob(): void
    {
        $this->checkGenerate();
        $this->checkGenerateFailed();
    }

    /*
    |--------------------------------------------------------------------------
    | ХЕЛПЕРЫ
    |--------------------------------------------------------------------------
    */

    private function checkGenerate(): void
    {
        $this->app->call([new ReportGenerateJob($this->report->id), 'handle']);

        $this->report->refresh();
        $this->assertSame(ReportStatus::READY, $this->report->status_const);
        $this->assertSame("report_{$this->report->id}.xlsx", $this->report->file_path);
        $this->assertNotNull($this->report->completed_at);

        $disk = Storage::disk('reports');
        $this->assertTrue($disk->exists((string) $this->report->file_path));
        $this->assertNotSame('прошлый отчёт', $disk->get((string) $this->report->file_path));
        $this->assertGreaterThan(0, $disk->size((string) $this->report->file_path));

        // Временный файл после успешной записи не остаётся
        $this->assertSame([], $disk->files('tmp'));
    }

    /**
     * Если генерация падает на середине, отчёт помечается ошибкой и файла не остаётся
     */
    private function checkGenerateFailed(): void
    {
        // Диск указывает в недоступный каталог, запись файла упадёт
        config()->set('filesystems.disks.reports.root', '/proc/недоступный/путь');
        Storage::forgetDisk('reports');

        $job = new ReportGenerateJob($this->reportBrokenDisk->id);

        try {
            $this->app->call([$job, 'handle']);
            $this->fail('Ожидалось исключение при генерации отчёта');
        } catch (Throwable $exception) {
            $job->failed($exception);
        }

        $this->reportBrokenDisk->refresh();
        $this->assertSame(ReportStatus::FAILED, $this->reportBrokenDisk->status_const);
        $this->assertNotNull($this->reportBrokenDisk->error);
        $this->assertNull($this->reportBrokenDisk->file_path);
    }
}
