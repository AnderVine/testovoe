<?php

declare(strict_types=1);

namespace App\Actions\Notification\Dto;

final class NotificationCreateDto
{
    public function __construct(
        public readonly int $user_id,
        public readonly string $channel,
        public readonly string $message,
        public readonly ?string $idempotency_key = null,
    ) {}
}
