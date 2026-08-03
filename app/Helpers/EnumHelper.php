<?php

declare(strict_types=1);

namespace App\Helpers;

use BackedEnum;
use InvalidArgumentException;

class EnumHelper
{
    /**
     * Коды всех кейсов перечисления: в базе значение лежит числом, наружу отдаём имя кейса
     *
     * @param  class-string<BackedEnum>  $enumClassName
     * @return string[]
     */
    public static function codes(string $enumClassName): array
    {
        if (! enum_exists($enumClassName)) {
            throw new InvalidArgumentException("{$enumClassName} не является перечислением");
        }

        return array_map(
            static fn (BackedEnum $case): string => self::convertEnumToCode($case),
            $enumClassName::cases()
        );
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  class-string<TEnum>  $enumClassName
     * @return TEnum|null
     */
    public static function convertCodeToEnum(string $code, string $enumClassName): ?BackedEnum
    {
        if (! enum_exists($enumClassName)) {
            throw new InvalidArgumentException("{$enumClassName} не является перечислением");
        }

        foreach ($enumClassName::cases() as $case) {
            if (self::convertEnumToCode($case) === $code) {
                return $case;
            }
        }

        return null;
    }

    public static function convertEnumToCode(BackedEnum $enum): string
    {
        return strtolower($enum->name);
    }
}
