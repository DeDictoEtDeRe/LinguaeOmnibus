<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use InvalidArgumentException;

final class MorphologyInput
{
    /**
     * @param array<string, mixed> $input
     */
    public static function requiredText(array $input, string $field): string
    {
        $value = $input[$field] ?? null;
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' must be a string.');
        }

        $value = trim($value);
        if ($value === '' || strlen($value) > 120) {
            throw new InvalidArgumentException($field . ' must contain 1 to 120 bytes.');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string> $choices
     */
    public static function choice(array $input, string $field, array $choices): string
    {
        $value = self::requiredText($input, $field);
        if (!in_array($value, $choices, true)) {
            throw new InvalidArgumentException($field . ' must be one of: ' . implode(', ', $choices) . '.');
        }

        return $value;
    }
}
