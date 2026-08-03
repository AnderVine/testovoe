<?php

declare(strict_types=1);

namespace Tests\Unit\FormRequests;

use App\Http\Requests\Notification\NotificationIndexRequest;
use App\Models\Enum\Notification\NotificationStatus;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\Unit\FormRequests\Core\FormRequestsTestCase;

class NotificationIndexRequestTest extends FormRequestsTestCase
{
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
        // Успешная валидация, оба фильтра заданы
        $request = $this->validateFormRequest(NotificationIndexRequest::class, [
            'user_id' => $this->user->id,
            'status' => 'sent',
            'channel' => 'email',
            'per_page' => 10,
        ]);

        $filter = $request->getFilter();
        $this->assertSame($this->user->id, $filter->user_id);
        $this->assertSame(NotificationStatus::SENT, $filter->status_const);
        $this->assertSame('email', $filter->channel);
        $this->assertSame(10, $request->getPerPage());

        // Фильтры необязательны, размер страницы по умолчанию
        $request = $this->validateFormRequest(NotificationIndexRequest::class, ['user_id' => $this->user->id]);

        $filter = $request->getFilter();
        $this->assertNull($filter->status_const);
        $this->assertNull($filter->channel);
        $this->assertSame(20, $request->getPerPage());

        // История запрашивается только по конкретному получателю
        $this->assertSame(['user_id'], $this->validateFormRequestExpectingError(NotificationIndexRequest::class, []));

        // Несуществующий пользователь
        $this->assertSame(['user_id'], $this->validateFormRequestExpectingError(NotificationIndexRequest::class, [
            'user_id' => $this->user->id + 100,
        ]));

        // Статуса delivered у нас нет
        $this->assertSame(['status'], $this->validateFormRequestExpectingError(NotificationIndexRequest::class, [
            'user_id' => $this->user->id,
            'status' => 'delivered',
        ]));

        // Незарегистрированный канал
        $this->assertSame(['channel'], $this->validateFormRequestExpectingError(NotificationIndexRequest::class, [
            'user_id' => $this->user->id,
            'channel' => 'pigeon',
        ]));

        // Размер страницы ограничен сверху
        $this->assertSame(['per_page'], $this->validateFormRequestExpectingError(NotificationIndexRequest::class, [
            'user_id' => $this->user->id,
            'per_page' => 1000,
        ]));
    }
}
