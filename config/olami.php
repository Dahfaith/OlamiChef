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

    // Booking form: which questions each experience asks (by slug).
    //   event      date, time, location, guests
    //   residency  arrival and departure dates, location, guests, meals needed
    //   placement  start date, location, household size, days per week
    //   holiday    asks "one event or several days?" first, then the event
    //              questions or the villa residency questions
    // Experiences not listed here are events.
    'booking_kinds' => [
        'luxury-villa-stays' => 'residency',
        'private-chef-services' => 'placement',
        'holiday-culinary-experiences' => 'holiday',
    ],

    // Experiences whose occasion question is "What are we celebrating?".
    // Every other experience asks "Tell us what you need".
    'celebrating_experiences' => [
        'private-dining',
        'celebrations-and-special-occasions',
    ],

    // POPIA privacy notice: a draft until legal review. While false it shows
    // locally and on preview only, and the pre-launch check fails.
    'privacy_approved' => false,
];
