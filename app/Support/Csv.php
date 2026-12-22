<?php

namespace App\Support;

/** CSV helpers. */
class Csv
{
    /**
     * Make a value safe to open in a spreadsheet: text that starts with
     * = + - @ or a tab/return would run as a formula, so it gets a leading
     * apostrophe (shown as plain text by Excel, Sheets and LibreOffice).
     */
    public static function cell(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    public static function row(array $values): array
    {
        return array_map([self::class, 'cell'], $values);
    }
}
