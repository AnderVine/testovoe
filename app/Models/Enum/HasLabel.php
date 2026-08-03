<?php

declare(strict_types=1);

namespace App\Models\Enum;

interface HasLabel
{
    public function label(): string;
}
