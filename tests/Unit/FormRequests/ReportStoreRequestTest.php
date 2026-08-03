<?php

declare(strict_types=1);

namespace Tests\Unit\FormRequests;

use App\Http\Requests\Report\ReportStoreRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\Unit\FormRequests\Core\FormRequestsTestCase;

class ReportStoreRequestTest extends FormRequestsTestCase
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
    #[Group('Report')]
    public function testValidation(): void
    {
        // Успешная валидация, границы периода обрезаются до начала дня
        $request = $this->validateFormRequest(ReportStoreRequest::class, [
            'user_id' => $this->user->id,
            'period_from' => '2026-07-01 15:30:00',
            'period_to' => '2026-07-31',
        ]);

        $dto = $request->getDto();
        $this->assertSame($this->user->id, $dto->user_id);
        $this->assertSame('2026-07-01 00:00:00', $dto->period_from->toDateTimeString());
        $this->assertSame('2026-07-31 00:00:00', $dto->period_to->toDateTimeString());

        // Период из одного дня тоже допустим
        $this->validateFormRequest(ReportStoreRequest::class, [
            'user_id' => $this->user->id,
            'period_from' => '2026-07-01',
            'period_to' => '2026-07-01',
        ]);

        // Конец периода раньше начала
        $this->assertSame(['period_to'], $this->validateFormRequestExpectingError(ReportStoreRequest::class, [
            'user_id' => $this->user->id,
            'period_from' => '2026-07-31',
            'period_to' => '2026-07-01',
        ]));

        // Дата в неразбираемом формате
        $this->assertSame(['period_from'], $this->validateFormRequestExpectingError(ReportStoreRequest::class, [
            'user_id' => $this->user->id,
            'period_from' => 'вчера',
            'period_to' => '2026-07-31',
        ]));

        // Несуществующий пользователь
        $this->assertSame(['user_id'], $this->validateFormRequestExpectingError(ReportStoreRequest::class, [
            'user_id' => $this->user->id + 100,
            'period_from' => '2026-07-01',
            'period_to' => '2026-07-31',
        ]));

        // Обязательные поля не переданы
        $this->assertSame(
            ['user_id', 'period_from', 'period_to'],
            $this->validateFormRequestExpectingError(ReportStoreRequest::class, [])
        );
    }
}
