<?php

declare(strict_types=1);

namespace App\Actions\Report\Dto;

use Illuminate\Support\Carbon;

final class ReportCreateDto
{
    public function __construct(
        public readonly int $user_id,
        public readonly Carbon $period_from,
        public readonly Carbon $period_to,
    ) {}
}
