<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stage 4: step-by-step booking.
 *
 * Adds nullable booking columns only; existing bookings are untouched and
 * keep working (every new column may be empty). The one change to existing
 * rows is agreed wording on experiences, applied only where the text is
 * still the original seeded text, so an admin edit is never overwritten:
 * subtitles in sentence case, and one highlight reworded.
 */
return new class extends Migration
{
    /** slug => [original subtitle, sentence-case subtitle] */
    public const SUBTITLES = [
        'private-dining' => ['Intimate Multi-Course Culinary Experiences', 'Intimate multi-course culinary experiences'],
        'luxury-villa-stays' => ['Dedicated Culinary Residency Throughout Your Stay', 'Dedicated culinary residency throughout your stay'],
        'private-chef-services' => ['Discreet Personal Culinary Staffing', 'Discreet personal culinary staffing'],
        'celebrations-and-special-occasions' => ['Milestone Dinners, Anniversaries & Intimate Gatherings', 'Milestone dinners, anniversaries and intimate gatherings'],
        'corporate-and-private-events' => ['Executive Hospitality & Brand Gatherings', 'Executive hospitality and brand gatherings'],
        'holiday-culinary-experiences' => ['Festive Season & Destination Dining', 'Festive season and destination dining'],
        'bespoke-catering' => ['Elevated Gastronomy Beyond Standard Catering', 'Elevated gastronomy beyond standard catering'],
        'culinary-teams-for-larger-events' => ['Coordinated Brigades for Estate & Milestone Productions', 'Coordinated brigades for estate and milestone productions'],
    ];

    /** [original highlight, new highlight] */
    public const HIGHLIGHTS = [
        ['Seamless accommodation for all dietary preferences', 'Menus planned around your dietary needs'],
    ];

    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('end_date')->nullable();               // villa residencies: departure
            $table->string('meals_needed')->nullable();         // villa residencies: "breakfast,dinner"
            $table->unsignedTinyInteger('days_per_week')->nullable(); // private chef placement
            $table->text('allergies')->nullable();              // asked separately from dietary preferences
            $table->string('budget_band')->nullable();          // one of the bands set in admin
            $table->string('dish_slug')->nullable();            // carried from a dish card
            $table->string('menu_slug')->nullable();            // carried from a sample menu
            $table->timestamp('privacy_consented_at')->nullable();
            // One per review page: a second press of Send finds this booking
            // instead of creating another.
            $table->string('submission_token', 64)->nullable()->unique();
        });

        $this->rewrite(fn ($from, $to) => [$from, $to]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['end_date', 'meals_needed', 'days_per_week', 'allergies', 'budget_band', 'dish_slug', 'menu_slug', 'privacy_consented_at']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['submission_token']);
            $table->dropColumn('submission_token');
        });

        // Put the original wording back, again only where it is unchanged.
        $this->rewrite(fn ($from, $to) => [$to, $from]);
    }

    private function rewrite(callable $direction): void
    {
        foreach (self::SUBTITLES as $slug => [$original, $new]) {
            [$from, $to] = $direction($original, $new);
            DB::table('services')->where('slug', $slug)->where('subtitle', $from)->update(['subtitle' => $to]);
        }

        foreach (DB::table('services')->select('id', 'highlights')->get() as $row) {
            $list = json_decode((string) $row->highlights, true);
            if (! is_array($list)) {
                continue;
            }
            $changed = false;
            foreach (self::HIGHLIGHTS as [$original, $new]) {
                [$from, $to] = $direction($original, $new);
                foreach ($list as $i => $item) {
                    if ($item === $from) {
                        $list[$i] = $to;
                        $changed = true;
                    }
                }
            }
            if ($changed) {
                DB::table('services')->where('id', $row->id)->update(['highlights' => json_encode(array_values($list))]);
            }
        }
    }
};
