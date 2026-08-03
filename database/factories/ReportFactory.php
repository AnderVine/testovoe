<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enum\Report\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'period_from' => now()->subMonth()->startOfDay(),
            'period_to' => now()->startOfDay(),
            'status_const' => ReportStatus::PENDING,
        ];
    }

    public function ready(string $filePath): self
    {
        return $this->state(fn (): array => [
            'status_const' => ReportStatus::READY,
            'file_path' => $filePath,
            'completed_at' => now(),
        ]);
    }
}
