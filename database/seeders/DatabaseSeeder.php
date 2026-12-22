<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Owner admin user. An empty ADMIN_PASSWORD falls back to the local
        //    default, which is refused outside local development.
        $adminPassword = env('ADMIN_PASSWORD') ?: 'OlamiAdmin2026!';

        if ($adminPassword === 'OlamiAdmin2026!' && ! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Set ADMIN_PASSWORD before seeding a non-local environment.');
        }

        $user = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'owner@olamichef.co.za')],
            [
                'name' => 'Olami Owner',
                'password' => Hash::make($adminPassword),
            ]
        );

        AdminUser::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'full_name' => 'Olami Owner',
                'role' => 'owner',
                'is_active' => true,
            ]
        );

        // 2. Seed the 8 Required Culinary Services
        $services = [
            [
                'slug' => 'private-dining',
                'title' => 'Private dining',
                'subtitle' => 'Intimate Multi-Course Culinary Experiences',
                'description' => 'Transform your private residence or selected venue into an intimate fine-dining sanctuary. Our chefs curate bespoke multi-course tasting menus tailored to your palate, provenance preferences, and occasion.',
                'highlights' => ['Bespoke tasting menu consultation', 'Premium seasonal South African sourcing', 'Full kitchen preparation and discreet table service', 'Immaculate post-service kitchen restoration'],
                'display_order' => 1,
            ],
            [
                'slug' => 'luxury-villa-stays',
                'title' => 'Villa residencies',
                'subtitle' => 'Dedicated Culinary Residency Throughout Your Stay',
                'description' => 'Elevate your Cape Town, Winelands, Safari, or coastal villa residency with dedicated daily culinary care—from effortless artisan breakfasts and poolside lunches to candlelit evening dinners.',
                'highlights' => ['Full-stay or selected-day chef residency', 'Customised provisioning and pantry curation', 'Flexible dining schedules around your itinerary', 'Seamless accommodation for all dietary preferences'],
                'display_order' => 2,
            ],
            [
                'slug' => 'private-chef-services',
                'title' => 'Private chef placement',
                'subtitle' => 'Discreet Personal Culinary Staffing',
                'description' => 'Whether for an executive household, visiting dignitaries, or ongoing personal wellness dining, Olami places rigorously vetted private chefs who integrate seamlessly into your lifestyle.',
                'highlights' => ['Short-term and ongoing private placements', 'Tailored nutritional and dietary programming', 'Strict confidentiality and household professionalism', 'Direct oversight by the Olami Collective'],
                'display_order' => 3,
            ],
            [
                'slug' => 'celebrations-and-special-occasions',
                'title' => 'Celebrations',
                'subtitle' => 'Milestone Dinners, Anniversaries & Intimate Gatherings',
                'description' => 'Mark life\'s defining moments with a culinary experience crafted exclusively for your guests—from milestone birthdays and engagements to intimate family reunions.',
                'highlights' => ['Custom celebratory menu design', 'Curated wine and beverage pairing recommendations', 'Coordinated plating and table presentation', 'Dedicated culinary team scaled to your guest list'],
                'display_order' => 4,
            ],
            [
                'slug' => 'corporate-and-private-events',
                'title' => 'Corporate and private events',
                'subtitle' => 'Executive Hospitality & Brand Gatherings',
                'description' => 'Host board dinners, private client evenings, and diplomatic receptions with understated luxury. Our culinary teams deliver restaurant-calibre execution in private boardrooms, galleries, and estates.',
                'highlights' => ['Executive boardroom and estate dining', 'Refined canapé receptions or plated dinners', 'Synchronised pacing for speeches and programmes', 'Discreet, uniformed culinary presentation'],
                'display_order' => 5,
            ],
            [
                'slug' => 'holiday-culinary-experiences',
                'title' => 'Holiday culinary experiences',
                'subtitle' => 'Festive Season & Destination Dining',
                'description' => 'Savour the festive season, long weekends, and destination retreats without stepping into the kitchen. Our chefs craft memorable seasonal feasts rooted in South African hospitality.',
                'highlights' => ['Festive feasts and seasonal tasting menus', 'Outdoor fire-craft, harvest tables, and coastal dining', 'Effortless hosting for extended family stays', 'Advance provisioning for peak holiday periods'],
                'display_order' => 6,
            ],
            [
                'slug' => 'bespoke-catering',
                'title' => 'Bespoke catering',
                'subtitle' => 'Elevated Gastronomy Beyond Standard Catering',
                'description' => 'Far removed from generic catering, our bespoke service brings artisanal, chef-led gastronomy to private launches, gallery openings, and boutique estate gatherings.',
                'highlights' => ['100% custom-written menus per event', 'Seasonal, ethically sourced regional ingredients', 'Artisanal food styling and refined serviceware', 'Precision logistics from prep to service'],
                'display_order' => 7,
            ],
            [
                'slug' => 'culinary-teams-for-larger-events',
                'title' => 'Culinary teams for larger events',
                'subtitle' => 'Coordinated Brigades for Estate & Milestone Productions',
                'description' => 'For weddings, multi-day retreats, and large-scale luxury productions, Olami deploys cohesive brigades of executive chefs, sous chefs, and pastry specialists operating as one.',
                'highlights' => ['Executive Chef-led brigade coordination', 'Multi-station or plated banquet execution', 'Seamless collaboration with event planners and venues', 'Consistent luxury standards at scale'],
                'display_order' => 8,
            ],
        ];

        foreach ($services as $svc) {
            Service::firstOrCreate(
                ['slug' => $svc['slug']],
                array_merge($svc, [
                    'is_published' => true,
                    'suits' => \App\Support\ExperienceCopy::SUITS[$svc['slug']] ?? null,
                ])
            );
        }

        // 3. Default Site Settings (No fabricated contact details)
        SiteSetting::updateOrCreate(
            ['key' => 'homepage_content'],
            [
                'is_public' => true,
                'value' => [
                    'hero_eyebrow' => 'South Africa · Luxury Culinary Collective',
                    'hero_headline' => 'Exceptional Chefs. Extraordinary Experiences.',
                    'hero_subheadline' => 'Bespoke private dining, luxury villa culinary residencies, and vetted culinary staffing crafted for discerning hosts across South Africa.',
                    'intro_title' => 'The Art of Private Hospitality',
                    'intro_body' => 'Olami Chef Collective is a premium culinary staffing and private dining collective, created under the Chef Olami brand to connect clients with talented, carefully selected chefs for exceptional culinary experiences.',
                    'final_cta_title' => 'Begin Your Culinary Enquiry',
                    'final_cta_body' => 'Every Olami engagement is personally reviewed and curated. Submit your event details and our concierge will respond to confirm chef availability and bespoke menu direction.',
                ],
            ]
        );

        SiteSetting::updateOrCreate(
            ['key' => 'contact_info'],
            [
                'is_public' => true,
                'value' => [
                    'business_name' => 'Olami Chef Collective',
                    'location' => 'South Africa',
                    'concierge_email' => '',
                    'concierge_phone' => '',
                    'instagram_url' => '',
                    'linkedin_url' => '',
                    'operating_hours' => 'By Private Appointment · Monday to Sunday',
                ],
            ]
        );

        SiteSetting::updateOrCreate(
            ['key' => 'notification_settings'],
            [
                'is_public' => false,
                'value' => [
                    'owner_notification_email' => '',
                    'email_notifications_enabled' => true,
                ],
            ]
        );
    }
}
