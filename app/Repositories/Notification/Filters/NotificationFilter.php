<?php

declare(strict_types=1);

namespace App\Repositories\Notification\Filters;

use App\Models\Enum\Notification\NotificationStatus;

final class NotificationFilter
{
    public function __construct(
        public readonly ?int $user_id = null,
        public readonly ?NotificationStatus $status_const = null,
        public readonly ?string $channel = null,
    ) {}
}
