<?php

return [
    /*
    | Draft and placeholder content (draft dishes, [PLACEHOLDER] copy, sample
    | FAQs) shows on local and preview builds only. Production never shows it,
    | whatever this is set to: see App\Support\Content::drafts().
    */
    'show_drafts' => (bool) env('SHOW_DRAFTS', true),

    // Regions used to group and filter signature dishes.
    'regions' => [
        'west-coast' => 'West Coast',
        'winelands' => 'Winelands',
        'karoo' => 'Karoo',
        'kwazulu-natal' => 'KwaZulu-Natal',
    ],

    // Library photos (config/photos.php) for experiences without an uploaded
    // photo. Stock photos: never presented as Olami chefs, clients or events.
    'experience_photos' => [
        'private-dining' => 'home-kitchen-cooking',
        'private-chef-services' => 'salmon-quinoa-bowl',
    ],

    // POPIA privacy notice: a draft until legal review. While false it shows
    // locally and on preview only, and the pre-launch check fails.
    'privacy_approved' => false,
];
