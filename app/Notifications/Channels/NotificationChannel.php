<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Models\Notification;

interface NotificationChannel
{
    /**
     * Отправляет уведомление. Любое исключение означает неудачную попытку доставки.
     */
    public function send(Notification $notification): void;
}
