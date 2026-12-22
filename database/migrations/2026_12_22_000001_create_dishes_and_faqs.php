<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Signature dishes, FAQs and the redesigned homepage copy.
 *
 * Only adds: new tables, draft rows when a table is empty, and a new
 * "homepage" setting when it does not exist yet. Existing rows (including the
 * old "homepage_content" setting) are never changed or removed.
 * Draft rows never show in production (App\Support\Content::drafts()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dishes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('region')->nullable(); // key of config('olami.regions')
            $table->text('description')->nullable();
            $table->string('photo_key')->nullable(); // entry in config/photos.php
            $table->string('image_path')->nullable(); // uploaded photo (Stage 5)
            $table->string('image_alt')->nullable();
            $table->string('status')->default('draft'); // draft | approved
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'display_order']);
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('topic')->nullable(); // allergies, travel, kitchen, notice
            $table->string('question');
            $table->text('answer')->nullable();
            $table->string('status')->default('draft'); // draft | approved
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'display_order']);
        });

        $now = now();

        $dishes = [
            ['durban-samoosas', 'Durban samoosas', 'kwazulu-natal', 'samosas-green-chilli'],
            ['braai-glazed-ribs', 'Braai-glazed ribs', null, 'grilled-ribs-board'],
            ['durban-style-prawn-curry', 'Durban-style prawn curry', 'kwazulu-natal', null],
            ['braaied-snoek-apricot-glaze', 'Braaied snoek, apricot glaze', 'west-coast', null],
            ['pinotage-braised-short-rib', 'Pinotage-braised short rib', 'winelands', null],
            ['slow-roasted-karoo-lamb', 'Slow-roasted Karoo lamb', 'karoo', null],
        ];
        if (DB::table('dishes')->count() === 0) {
            foreach ($dishes as $i => [$slug, $name, $region, $photo]) {
                DB::table('dishes')->insert([
                    'slug' => $slug,
                    'name' => $name,
                    'region' => $region,
                    'description' => null, // the card shows the draft note, never stored as copy
                    'photo_key' => $photo,
                    'status' => 'draft',
                    'display_order' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $faqs = [
            ['allergies', 'Can you cook for allergies and dietary needs?'],
            ['travel', 'Which areas do you travel to?'],
            ['kitchen', 'What do you need from my kitchen?'],
            ['notice', 'How far ahead should I book?'],
        ];
        if (DB::table('faqs')->count() === 0) {
            foreach ($faqs as $i => [$topic, $question]) {
                DB::table('faqs')->insert([
                    'topic' => $topic,
                    'question' => $question,
                    'answer' => null,
                    'status' => 'draft',
                    'display_order' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (! DB::table('site_settings')->where('key', 'homepage')->exists()) {
            DB::table('site_settings')->insert([
                'key' => 'homepage',
                'is_public' => true,
                'value' => json_encode(self::homepageCopy()),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Removes only what up() created. The "homepage" setting is kept, as
        // it may hold copy edited in admin.
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('dishes');
    }

    /** Draft copy supplied by the owner (to be confirmed with the client). */
    public static function homepageCopy(): array
    {
        return [
            'hero_title' => 'Exceptional chefs. Extraordinary experiences.',
            'hero_intro' => 'Private dining, villa residencies and trusted culinary staff for hosts across South Africa.',
            'panels' => [
                ['service' => 'private-dining', 'title' => 'Private dining', 'body' => 'A tasting menu cooked and served in your own home, from two guests to a full table.'],
                ['service' => 'celebrations-and-special-occasions', 'title' => 'Celebrations', 'body' => 'Milestone dinners, anniversaries and intimate gatherings, planned around your guests.'],
                ['service' => 'luxury-villa-stays', 'title' => 'Villa residencies', 'body' => 'A chef in residence for your stay, from slow breakfasts to late dinners outside.'],
                ['service' => 'private-chef-services', 'title' => 'Private chef placement', 'body' => 'Vetted, discreet chefs for households that need regular help.'],
            ],
            'steps' => [
                ['title' => 'We talk.', 'body' => 'Tell us the date, place, guests and dietary needs.'],
                ['title' => 'We plan.', 'body' => 'We suggest a chef and a menu for you to shape.'],
                ['title' => 'You host.', 'body' => 'We cook and serve while you enjoy your guests.'],
            ],
            'enquiry_title' => 'What are we celebrating?',
            // Supplied later by the owner. Empty = placeholder locally, hidden in production.
            'story_title' => '',
            'story_body' => '',
        ];
    }
};
