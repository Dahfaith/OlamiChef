<?php

namespace App\Support;

/**
 * Whether guest emails may be sent. Until an email provider is connected the
 * mailer is "log" (Laravel's default), which writes each whole email (name,
 * contact details, allergies) into the application log; in production that
 * is stderr, i.e. the hosting logs. So nothing is sent through it.
 */
class Mailer
{
    public static function canSend(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null, ''], true);
    }
}
