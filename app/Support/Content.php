<?php

namespace App\Support;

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
            return false;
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
