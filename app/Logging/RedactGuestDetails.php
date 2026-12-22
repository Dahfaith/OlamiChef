<?php

namespace App\Logging;

use Illuminate\Database\QueryException;
use Illuminate\Log\Logger;
use Monolog\LogRecord;
use Throwable;

/**
 * Keeps guest details out of every log line, at every level.
 *
 * - Email addresses and phone numbers are replaced in messages and context.
 * - Exceptions are logged as class, code, place and a cleaned message, with
 *   a stack trace of file:line only (no argument values).
 * - Database errors never include the values that were being saved (names,
 *   emails, allergies...): only the SQL with its ? placeholders.
 *
 * Attached to the log channels in config/logging.php with 'tap'.
 */
class RedactGuestDetails
{
    public function __invoke(Logger $logger): void
    {
        $logger->getLogger()->pushProcessor(function (LogRecord $record) {
            // A database error's message quotes the values being saved: replace it whole.
            $e = $record->context['exception'] ?? null;
            $message = $e instanceof QueryException
                ? 'Database error ' . $e->getCode() . ' running: ' . $e->getSql()
                : self::clean($record->message);

            return $record->with(
                message: $message,
                context: self::cleanArray($record->context),
                extra: self::cleanArray($record->extra),
            );
        });
    }

    public static function clean(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email removed]', $text) ?? '';

        // Phone-like runs: 7+ digits, optionally with +, spaces, dashes or
        // brackets. Dates and times (2026-12-22) are left alone.
        return preg_replace_callback('/\+?\d[\d ()\-]{5,}\d/', function ($m) {
            $run = $m[0];
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $run) || preg_match_all('/\d/', $run) < 7) {
                return $run;
            }

            return '[number removed]';
        }, $text) ?? '';
    }

    private static function cleanArray(array $data): array
    {
        foreach ($data as $key => $value) {
            $data[$key] = match (true) {
                $value instanceof Throwable => self::exception($value),
                is_string($value) => self::clean($value),
                is_array($value) => self::cleanArray($value),
                default => $value,
            };
        }

        return $data;
    }

    private static function exception(Throwable $e): array
    {
        // Database drivers quote the row in their messages ("Failing row
        // contains (…, Ada, ada@…)"): keep only the error code.
        $message = match (true) {
            $e instanceof QueryException => 'Database error ' . $e->getCode() . ' running: ' . $e->getSql(),
            $e instanceof \PDOException => 'Database error ' . $e->getCode(),
            default => self::clean($e->getMessage()),
        };

        $trace = collect($e->getTrace())->take(15)
            ->map(fn ($f) => ($f['file'] ?? '?') . ':' . ($f['line'] ?? '?') . ' ' . ($f['class'] ?? '') . ($f['type'] ?? '') . ($f['function'] ?? ''))
            ->all();

        return array_filter([
            'class' => get_class($e),
            'code' => $e->getCode(),
            'message' => $message,
            'at' => $e->getFile() . ':' . $e->getLine(),
            'trace' => $trace,
            'previous' => $e->getPrevious() ? self::exception($e->getPrevious()) : null,
        ], fn ($v) => $v !== null);
    }
}
