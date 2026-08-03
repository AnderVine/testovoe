<?php

declare(strict_types=1);

namespace App\Http\Requests\Report;

use App\Actions\Report\Dto\ReportCreateDto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReportStoreRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
        ];
    }

    public function getDto(): ReportCreateDto
    {
        return new ReportCreateDto(
            user_id: (int) $this->validated('user_id'),
            period_from: Carbon::parse((string) $this->validated('period_from'))->startOfDay(),
            period_to: Carbon::parse((string) $this->validated('period_to'))->startOfDay(),
        );
    }
}
