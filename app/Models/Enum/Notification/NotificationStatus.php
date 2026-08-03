<?php

declare(strict_types=1);

namespace App\Models\Enum\Notification;

use App\Models\Enum\HasLabel;

enum NotificationStatus: int implements HasLabel
{
    case PENDING = 1;
    case SENT = 2;
    case FAILED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'В обработке',
            self::SENT => 'Отправлено',
            self::FAILED => 'Ошибка',
        };
    }
}
