<?php

declare(strict_types=1);

use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('notifications', [NotificationController::class, 'index']);
Route::post('notifications', [NotificationController::class, 'store']);
Route::get('notifications/{notification}', [NotificationController::class, 'show']);

Route::post('reports', [ReportController::class, 'store']);
Route::get('reports/{report}', [ReportController::class, 'show']);
Route::get('reports/{report}/download', [ReportController::class, 'download']);
