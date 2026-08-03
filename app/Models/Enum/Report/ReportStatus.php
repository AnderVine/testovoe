<?php

declare(strict_types=1);

namespace App\Models\Enum\Report;

use App\Models\Enum\HasLabel;

enum ReportStatus: int implements HasLabel
{
    case PENDING = 1;
    case PROCESSING = 2;
    case READY = 3;
    case FAILED = 4;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'В очереди',
            self::PROCESSING => 'Формируется',
            self::READY => 'Готов',
            self::FAILED => 'Ошибка',
        };
    }
}
