<?php

namespace App\Support;

use App\Models\AdminUser;
use App\Models\Chef;
use App\Models\GalleryItem;
use App\Models\SampleMenu;

/**
 * Decides whether draft and placeholder content may be shown.
 *
 * - Production: never, even if SHOW_DRAFTS is set.
 * - Local: yes, unless the page is opened with ?as=live, which shows the
 *   page exactly as production would (used for review and tests).
 * - Anything else (preview builds): config('olami.show_drafts').
 */
class Content
{
    public static function drafts(): bool
    {
        $app = app();

        if ($app->environment('production')) {
            return self::previewing();
        }

        if ($app->environment('local', 'testing') && $app->bound('request') && request()->query('as') === 'live') {
            return false;
        }

        return (bool) config('olami.show_drafts', true);
    }

    /**
     * Main navigation. Chefs and Gallery are left out where they have nothing
     * published, so production never links to an empty page.
     *
     * @return array<int, array{route: string, match: string, label: string}>
     */
    public static function nav(): array
    {
        $drafts = self::drafts();
        $links = [
            ['route' => 'experiences', 'match' => 'experiences*', 'label' => 'Experiences'],
            ['route' => 'chefs.index', 'match' => 'chefs.*', 'label' => 'Chefs',
                'show' => $drafts || Chef::where('is_published', true)->exists()],
            ['route' => 'menus.index', 'match' => 'menus.*', 'label' => 'Menus',
                'show' => $drafts || SampleMenu::where('status', 'approved')->exists()],
            ['route' => 'gallery', 'match' => 'gallery', 'label' => 'Gallery',
                'show' => $drafts || GalleryItem::where('is_published', true)->exists()],
            ['route' => 'about', 'match' => 'about', 'label' => 'About'],
            ['route' => 'contact', 'match' => 'contact', 'label' => 'Contact'],
        ];

        return array_values(array_filter($links, fn ($l) => $l['show'] ?? true));
    }

    /**
     * Admin preview: a signed-in, active admin opening a page with
     * ?preview=1 sees drafts, marked as such. Nobody else ever does.
     */
    public static function previewing(): bool
    {
        $app = app();
        if (! $app->bound('request') || request()->query('preview') !== '1') {
            return false;
        }

        $request = request();
        if (! $request->attributes->has('olami.preview')) {
            $id = auth()->id();
            $request->attributes->set('olami.preview',
                $id !== null && AdminUser::where('user_id', $id)->where('is_active', true)->exists());
        }

        return (bool) $request->attributes->get('olami.preview');
    }

    /**
     * Contact details for the public site. On the live site any value that
     * is still a placeholder or an example (e.g. "[PLACEHOLDER]",
     * "example.com", "000 0000") is left out, so it is never shown.
     */
    public static function contactInfo(): array
    {
        $info = (array) \App\Models\SiteSetting::getValue('contact_info', []);
        if (self::drafts()) {
            return $info;
        }

        return array_map(fn ($v) => is_string($v) && self::isPlaceholder($v) ? '' : $v, $info);
    }

    public static function isPlaceholder(string $value): bool
    {
        return (bool) preg_match('/placeholder|example\.(com|org|net)|\b0{3}\s?0{4}\b|x{3,}|lorem|\btbc\b|\btbd\b|to be confirmed/i', $value);
    }

    /** The privacy notice may be shown (approved, or drafts allowed). */
    public static function privacyVisible(): bool
    {
        return (bool) config('olami.privacy_approved') || self::drafts();
    }

    /** True when the page is being viewed as production would show it. */
    public static function live(): bool
    {
        return ! self::drafts();
    }
}
