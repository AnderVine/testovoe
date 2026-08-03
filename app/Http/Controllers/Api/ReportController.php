<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Report\ReportCreateAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ReportStoreRequest;
use App\Http\Resources\ReportResource;
use App\Models\Enum\Report\ReportStatus;
use App\Models\Report;
use App\Services\Report\ReportFileService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportCreateAction $reportCreateAction,
        private readonly ReportFileService $reportFileService,
    ) {}

    /**
     * @throws Throwable
     */
    public function store(ReportStoreRequest $request): JsonResponse
    {
        $report = $this->reportCreateAction->execute($request->getDto());

        return ReportResource::make($report)
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }

    public function show(Report $report): ReportResource
    {
        return ReportResource::make($report);
    }

    public function download(Report $report): StreamedResponse
    {
        if ($report->status_const !== ReportStatus::READY || $report->file_path === null) {
            abort(Response::HTTP_CONFLICT, 'Отчёт ещё не готов');
        }

        return $this->reportFileService->getDisk()->download($report->file_path, "report_{$report->id}.xlsx");
    }
}
