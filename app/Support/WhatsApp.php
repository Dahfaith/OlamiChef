<?php

namespace App\Support;

/**
 * wa.me links. The pre-filled message names the page only: never a guest's
 * name, booking details or reference.
 */
class WhatsApp
{
    public static function url(?string $number, ?string $page = null, ?string $message = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);
        if ($digits === '') {
            return null;
        }
        $pageName = $page ?: 'your website';
        $text = $message ?: "Hi Olami Chef Collective, I'm looking at {$pageName} (" . url()->current() . ") and I'd like to ask about a booking.";

        return "https://wa.me/{$digits}?text=" . rawurlencode($text);
    }

    public static function number(): ?string
    {
        return \App\Models\SiteSetting::getValue('contact_info', [])['whatsapp_number'] ?? null;
    }
}
