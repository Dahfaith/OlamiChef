<?php

namespace App\Support;

/**
 * Draft copy for experiences that is not in the original data.
 * Shown locally and on preview only until approved in admin
 * (services.suits_approved). Drawn only from each experience's existing
 * description: no new facts.
 */
class ExperienceCopy
{
    /** "Who it suits", keyed by experience slug. */
    public const SUITS = [
        'private-dining' => 'Hosts who would like a tasting menu at home, from two guests to a full table, without cooking or clearing up.',
        'luxury-villa-stays' => 'Guests in a villa or holiday home who want meals taken care of for the whole stay or for selected days.',
        'private-chef-services' => 'Households that need a chef for a short time or on an ongoing basis, including those following a set diet.',
        'celebrations-and-special-occasions' => 'Anyone marking a birthday, anniversary, engagement or family reunion who wants the meal built around their guests.',
        'corporate-and-private-events' => 'Companies and hosts planning board dinners, client evenings or receptions in a private space.',
        'holiday-culinary-experiences' => 'Families and groups away for the festive season, a long weekend or a holiday who would rather not cook.',
        'bespoke-catering' => 'Launches, gallery openings and estate gatherings that need chef-led food rather than standard catering.',
        'culinary-teams-for-larger-events' => 'Weddings, retreats over several days and large events that need a full kitchen team working with planners and venues.',
    ];

}
