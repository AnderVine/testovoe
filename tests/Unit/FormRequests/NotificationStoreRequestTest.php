<?php

declare(strict_types=1);

namespace Tests\Unit\FormRequests;

use App\Http\Requests\Notification\NotificationStoreRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\Unit\FormRequests\Core\FormRequestsTestCase;

class NotificationStoreRequestTest extends FormRequestsTestCase
{
    private const IDEMPOTENCY_KEY = 'ff6b8c1e-6c1a-4f5f-9d0a-2f5f0c1e6b8c';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * @throws ValidationException
     */
    #[Group('Validator')]
    #[Group('Notification')]
    public function testValidation(): void
    {
        // Успешная валидация, сообщение ровно в 500 символов
        $message = str_repeat('a', 500);
        $request = $this->validateFormRequest(NotificationStoreRequest::class, [
            'user_id' => $this->user->id,
            'channel' => 'email',
            'message' => $message,
        ], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $dto = $request->getDto();
        $this->assertSame($this->user->id, $dto->user_id);
        $this->assertSame('email', $dto->channel);
        $this->assertSame($message, $dto->message);
        $this->assertSame(self::IDEMPOTENCY_KEY, $dto->idempotency_key);

        // Без заголовка ключ идемпотентности не заполняется
        $request = $this->validateFormRequest(NotificationStoreRequest::class, [
            'user_id' => $this->user->id,
            'channel' => 'telegram',
            'message' => 'Заказ собран',
        ]);
        $this->assertNull($request->getDto()->idempotency_key);

        // Пустой заголовок — то же самое, иначе разные запросы схлопнутся в одно уведомление
        $request = $this->validateFormRequest(NotificationStoreRequest::class, [
            'user_id' => $this->user->id,
            'channel' => 'telegram',
            'message' => 'Заказ собран',
        ], ['Idempotency-Key' => '']);
        $this->assertNull($request->getDto()->idempotency_key);

        // Сообщение длиннее 500 символов
        $this->assertSame(['message'], $this->validateFormRequestExpectingError(NotificationStoreRequest::class, [
            'user_id' => $this->user->id,
            'channel' => 'email',
            'message' => str_repeat('a', 501),
        ]));

        // Пустое сообщение
        $this->assertSame(['message'], $this->validateFormRequestExpectingError(NotificationStoreRequest::class, [
            'user_id' => $this->user->id,
            'channel' => 'email',
            'message' => '',
        ]));

        // Незарегистрированный канал
        $this->assertSame(['channel'], $this->validateFormRequestExpectingError(NotificationStoreRequest::class, [
            'user_id' => $this->user->id,
            'channel' => 'pigeon',
            'message' => 'Привет',
        ]));

        // Несуществующий пользователь
        $this->assertSame(['user_id'], $this->validateFormRequestExpectingError(NotificationStoreRequest::class, [
            'user_id' => $this->user->id + 100,
            'channel' => 'email',
            'message' => 'Привет',
        ]));

        // Обязательные поля не переданы
        $this->assertSame(
            ['user_id', 'channel', 'message'],
            $this->validateFormRequestExpectingError(NotificationStoreRequest::class, [])
        );
    }
}
