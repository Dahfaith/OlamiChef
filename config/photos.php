<?php

/**
 * Photo library for the site. Sizes and WebP files come from
 * public/images/food/manifest.json (built by scripts/images/build.php).
 *
 * stock: true marks licensed stock photography. Stock photos must never be
 * presented as Chef Olami, the team or clients, and never appear in the
 * real-events gallery.
 *
 * focus: CSS object-position, so cropping keeps the food centred.
 *
 * group: photos made from the same original share a group; only one photo
 * per group may appear on a page.
 */

return [
    // Prawn photo: homepage hero only, and never named as a dish. It looks like
    // gumbo, so never use it for "Durban-style prawn curry" (that dish keeps a
    // placeholder). Samosas: dish card only. Stock photos throughout: never
    // present people as Chef Olami, the team or clients, never in the events gallery.
    'prawn-curry-cutout' => [
        'file' => 'images/food/web/prawn-curry-cutout.png',
        'group' => 'prawn-curry-rice',
        'alt' => 'Prawns in a rich brown sauce with a mound of rice, okra, tomato and fresh coriander, served in a white enamel bowl with a blue rim',
        'stock' => true,
        'focus' => '50% 50%',
    ],
    'prawn-curry-rice' => [
        'file' => 'images/food/prawn-curry-rice.jpg',
        'alt' => 'Prawns in a rich brown sauce with a mound of rice, okra, tomato and fresh coriander, served in a white enamel bowl on a wooden table',
        'stock' => true,
        'focus' => '50% 60%',
    ],
    'samosas-green-chilli' => [
        'file' => 'images/food/samosas-green-chilli.jpg',
        'alt' => 'Golden fried samoosas on a wooden board with a green chilli, pomegranate seeds and two dipping sauces',
        'stock' => true,
        'focus' => '50% 55%',
    ],
    'grilled-ribs-board' => [
        'file' => 'images/food/grilled-ribs-board.jpg',
        'alt' => 'A rack of glazed ribs on a wooden board with sliced tomato, pickles, a bucket of chips and a bowl of barbecue sauce',
        'stock' => true,
        'focus' => '58% 62%',
    ],
    'salmon-quinoa-bowl' => [
        'file' => 'images/food/salmon-quinoa-bowl.jpg',
        'alt' => 'Overhead view of glazed salmon with green beans, cherry tomatoes and quinoa in a bowl, with small bowls of tomatoes and pesto beside it',
        'stock' => true,
        'focus' => '54% 50%',
    ],
    'home-kitchen-cooking' => [
        'file' => 'images/food/home-kitchen-cooking.jpg',
        'alt' => 'Two people smiling as they prepare food together at a wooden counter in a bright home kitchen',
        'stock' => true,
        'focus' => '58% 45%',
    ],
];
