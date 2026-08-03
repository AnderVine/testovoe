<?php

declare(strict_types=1);

namespace App\Http\Requests\Notification;

use App\Helpers\EnumHelper;
use App\Models\Enum\Notification\NotificationStatus;
use App\Repositories\Notification\Filters\NotificationFilter;
use App\Services\Notification\NotificationChannelResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationIndexRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(NotificationChannelResolver $notificationChannelResolver): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::in(EnumHelper::codes(NotificationStatus::class))],
            'channel' => ['nullable', 'string', Rule::in($notificationChannelResolver->getChannelKeys())],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function getFilter(): NotificationFilter
    {
        $status = $this->validated('status');
        $channel = $this->validated('channel');

        return new NotificationFilter(
            user_id: (int) $this->validated('user_id'),
            status_const: $status === null ? null : EnumHelper::convertCodeToEnum((string) $status, NotificationStatus::class),
            channel: $channel === null ? null : (string) $channel,
        );
    }

    public function getPerPage(): int
    {
        return (int) ($this->validated('per_page') ?? 20);
    }
}
