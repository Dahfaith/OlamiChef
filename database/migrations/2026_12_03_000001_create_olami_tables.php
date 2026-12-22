<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('email')->unique();
            $table->string('full_name');
            $table->string('role')->default('owner'); // owner | manager
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('chefs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('title')->default('Private Chef');
            $table->text('bio');
            $table->json('specialties')->nullable();
            $table->unsignedInteger('experience_years')->default(0);
            $table->json('cuisine_expertise')->nullable();
            $table->text('background')->nullable();
            $table->string('photo_url')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false);
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'is_featured', 'display_order']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('description');
            $table->json('highlights')->nullable();
            $table->string('image_url')->nullable();
            $table->boolean('is_published')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'display_order']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number')->unique();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone_country_code')->default('+27');
            $table->string('phone_number');
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('service_name');
            $table->date('preferred_date');
            $table->string('preferred_time');
            $table->string('event_location');
            $table->unsignedInteger('guest_count');
            $table->text('cuisine_preferences')->nullable();
            $table->text('dietary_requirements')->nullable();
            $table->text('special_requests')->nullable();
            $table->foreignId('preferred_chef_id')->nullable()->constrained('chefs')->nullOnDelete();
            $table->text('additional_info')->nullable();
            $table->foreignId('assigned_chef_id')->nullable()->constrained('chefs')->nullOnDelete();
            $table->string('status')->default('pending'); // pending, under_review, approved, declined, completed, cancelled
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('reference_number');
        });

        Schema::create('booking_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('author_email');
            $table->text('note');
            $table->string('status_change_from')->nullable();
            $table->string('status_change_to')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'created_at']);
        });

        Schema::create('gallery', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('caption')->nullable();
            $table->string('category');
            $table->string('image_url');
            $table->string('alt_text');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'category', 'display_order']);
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('client_context')->nullable();
            $table->text('quote');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['is_approved', 'is_featured']);
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('contact_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('subject');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_enquiries');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('gallery');
        Schema::dropIfExists('booking_notes');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('services');
        Schema::dropIfExists('chefs');
        Schema::dropIfExists('admin_users');
    }
};
