<?php

namespace App\Support;

use Illuminate\Http\Request;

class AmountFormat
{
    public static function display(mixed $value): string
    {
        $value = self::plain($value);
        if ($value === null || $value === '') {
            return '';
        }
        if (! is_numeric($value)) {
            return is_scalar($value) ? (string) $value : '';
        }

        $amount = round((float) $value, 2);

        return number_format($amount, floor($amount) == $amount ? 0 : 2);
    }

    public static function plain(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return str_replace([',', '٬', ' '], '', trim($value));
    }

    public static function filter(mixed $value): ?float
    {
        $value = self::plain($value);

        return is_numeric($value) ? (float) $value : null;
    }

    public static function normalizeRequest(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if ($request->has($field)) {
                $value = self::plain($request->input($field));
                $request->merge([$field => $value === '' ? null : $value]);
            }
        }
    }
}
