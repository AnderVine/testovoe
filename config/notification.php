<?php

declare(strict_types=1);

use App\Notifications\Channels\EmailChannel;
use App\Notifications\Channels\TelegramChannel;

return [

    /*
     * Зарегистрированные каналы отправки. Ключ канала используется в API и хранится в БД.
     * Чтобы добавить канал, достаточно реализовать NotificationChannel и добавить строку сюда.
     */
    'channels' => [
        'email' => EmailChannel::class,
        'telegram' => TelegramChannel::class,
    ],

    'send' => [
        'queue' => env('NOTIFICATION_QUEUE', 'notifications'),
        'tries' => (int) env('NOTIFICATION_TRIES', 5),
        'backoff' => [10, 30, 60, 300],
        'stale_after_minutes' => (int) env('NOTIFICATION_STALE_AFTER_MINUTES', 15),
    ],

    /*
     * Доля неудачных отправок в заглушках каналов, от 0 до 1. Нужна, чтобы вручную посмотреть на ретраи.
     */
    'stub_failure_rate' => (float) env('NOTIFICATION_STUB_FAILURE_RATE', 0),

    'report' => [
        'queue' => env('REPORT_QUEUE', 'reports'),
        'tries' => (int) env('REPORT_TRIES', 3),
        'disk' => 'reports',
    ],

];
