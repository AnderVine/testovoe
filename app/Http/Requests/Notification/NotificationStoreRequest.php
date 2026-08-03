<?php

declare(strict_types=1);

namespace App\Http\Requests\Notification;

use App\Actions\Notification\Dto\NotificationCreateDto;
use App\Services\Notification\NotificationChannelResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationStoreRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(NotificationChannelResolver $notificationChannelResolver): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'channel' => ['required', 'string', Rule::in($notificationChannelResolver->getChannelKeys())],
            'message' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function getDto(): NotificationCreateDto
    {
        $idempotencyKey = $this->validated('idempotency_key');

        return new NotificationCreateDto(
            user_id: (int) $this->validated('user_id'),
            channel: (string) $this->validated('channel'),
            message: (string) $this->validated('message'),
            idempotency_key: $idempotencyKey === null ? null : (string) $idempotencyKey,
        );
    }

    protected function prepareForValidation(): void
    {
        $idempotencyKey = $this->header('Idempotency-Key');

        $this->merge(['idempotency_key' => $idempotencyKey === '' ? null : $idempotencyKey]);
    }
}
