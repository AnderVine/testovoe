<?php

declare(strict_types=1);

return [
    'after_or_equal' => 'Поле :attribute должно быть не раньше :date.',
    'date' => 'Поле :attribute не является корректной датой.',
    'exists' => 'Выбранное значение поля :attribute не найдено.',
    'in' => 'Выбранное значение поля :attribute недопустимо.',
    'integer' => 'Поле :attribute должно быть целым числом.',
    'max' => [
        'numeric' => 'Поле :attribute не должно быть больше :max.',
        'string' => 'Поле :attribute не должно быть длиннее :max символов.',
    ],
    'min' => [
        'numeric' => 'Поле :attribute должно быть не меньше :min.',
        'string' => 'Поле :attribute должно быть не короче :min символов.',
    ],
    'required' => 'Поле :attribute обязательно для заполнения.',
    'string' => 'Поле :attribute должно быть строкой.',

    'attributes' => [
        'channel' => 'канал',
        'idempotency_key' => 'ключ идемпотентности',
        'message' => 'сообщение',
        'per_page' => 'размер страницы',
        'period_from' => 'начало периода',
        'period_to' => 'конец периода',
        'status' => 'статус',
        'user_id' => 'получатель',
    ],
];
