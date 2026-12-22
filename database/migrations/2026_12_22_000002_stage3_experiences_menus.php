<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stage 3: one display name per experience, "who it suits" copy (draft),
 * chef region, gallery photos linked to a chef, and sample menus.
 *
 * Only adds columns/tables and fills empty values. The one change to
 * existing rows is the agreed experience display names, applied only where
 * the title is still the original seeded one (an admin edit is kept).
 * Slugs and existing bookings (which store their own service_name) are
 * never touched.
 */
return new class extends Migration
{
    /** slug => [original seeded title, new display name] */
    public const NAMES = [
        'private-dining' => ['Private Dining', 'Private dining'],
        'luxury-villa-stays' => ['Luxury Villa Stays', 'Villa residencies'],
        'private-chef-services' => ['Private Chef Services', 'Private chef placement'],
        'celebrations-and-special-occasions' => ['Celebrations and Special Occasions', 'Celebrations'],
        'corporate-and-private-events' => ['Corporate and Private Events', 'Corporate and private events'],
        'holiday-culinary-experiences' => ['Holiday Culinary Experiences', 'Holiday culinary experiences'],
        'bespoke-catering' => ['Bespoke Catering', 'Bespoke catering'],
        'culinary-teams-for-larger-events' => ['Culinary Teams for Larger Events', 'Culinary teams for larger events'],
    ];

    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->text('suits')->nullable();
            $table->boolean('suits_approved')->default(false);
        });

        Schema::table('chefs', function (Blueprint $table) {
            $table->string('region')->nullable(); // key of config('olami.regions')
        });

        Schema::table('gallery', function (Blueprint $table) {
            $table->foreignId('chef_id')->nullable()->constrained('chefs')->nullOnDelete();
        });

        Schema::create('sample_menus', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('chef_id')->nullable()->constrained('chefs')->nullOnDelete();
            $table->json('courses')->nullable(); // [{course, dish, note}]
            $table->text('notes')->nullable();
            $table->string('status')->default('draft'); // draft | approved
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'display_order']);
        });

        foreach (self::NAMES as $slug => [$original, $name]) {
            DB::table('services')->where('slug', $slug)->where('title', $original)->update(['title' => $name]);
        }
        foreach (\App\Support\ExperienceCopy::SUITS as $slug => $text) {
            DB::table('services')->where('slug', $slug)->whereNull('suits')->update(['suits' => $text]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_menus');
        Schema::table('gallery', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chef_id');
        });
        Schema::table('chefs', function (Blueprint $table) {
            $table->dropColumn('region');
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['suits', 'suits_approved']);
        });
        // Display names are put back only where they are still the new ones.
        foreach (self::NAMES as $slug => [$original, $name]) {
            DB::table('services')->where('slug', $slug)->where('title', $name)->update(['title' => $original]);
        }
    }
};
