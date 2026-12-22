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
];
