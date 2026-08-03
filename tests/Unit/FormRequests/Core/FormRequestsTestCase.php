<?php

declare(strict_types=1);

namespace Tests\Unit\FormRequests\Core;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

abstract class FormRequestsTestCase extends TestCase
{
    /**
     * @template TFormRequest of FormRequest
     *
     * @param  class-string<TFormRequest>  $formRequestClassName
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     * @return TFormRequest
     *
     * @throws ValidationException
     */
    protected function validateFormRequest(string $formRequestClassName, array $data, array $headers = []): FormRequest
    {
        $formRequest = new $formRequestClassName();
        $formRequest->headers->add($headers);
        $formRequest->merge($data);
        $formRequest->setContainer($this->app);
        // На ошибке валидации реквест собирает адрес редиректа, вне http-запроса редиректор ему не проставлен
        $formRequest->setRedirector($this->app->make(Redirector::class));
        $formRequest->validateResolved();

        return $formRequest;
    }

    /**
     * @param  class-string<FormRequest>  $formRequestClassName
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    protected function validateFormRequestExpectingError(string $formRequestClassName, array $data): array
    {
        try {
            $this->validateFormRequest($formRequestClassName, $data);
        } catch (ValidationException $exception) {
            return array_keys($exception->errors());
        }

        $this->fail('Не выброшена ошибка валидации');
    }
}
