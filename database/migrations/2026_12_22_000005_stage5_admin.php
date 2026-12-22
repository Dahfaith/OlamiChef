<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stage 5 (admin). Adds only; no existing row is removed.
 *
 * - bookings.has_allergies: the answer to "Does anyone have an allergy?"
 *   (no | yes). Empty for bookings made before the question existed,
 *   which admin shows as "Not asked".
 * - bookings.anonymised_at: set when admin removes a guest's details.
 * - admin_audit_logs: who changed or exported what, and when.
 * - "Who it suits" for private chef placement: new wording, only where
 *   the old text has not been edited. It stays unapproved (hidden).
 */
return new class extends Migration
{
    private const SUITS_OLD = 'Households that need a chef for a short time or on an ongoing basis, including those following a set diet.';

    private const SUITS_NEW = 'Households that need a private chef for a short time or on an ongoing basis.';

    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('has_allergies', 8)->nullable(); // no | yes
            $table->timestamp('anonymised_at')->nullable();
        });

        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('admin_email')->nullable();
            $table->string('action', 60);
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('summary')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index('created_at');
        });

        // Gallery: when an admin confirmed the photo is from a real Olami
        // event and that the people shown agreed to it being used.
        Schema::table('gallery', function (Blueprint $table) {
            $table->timestamp('consent_confirmed_at')->nullable();
            $table->string('consent_confirmed_by')->nullable();
        });

        $this->rewordSuits();
    }

    /** New "who it suits" wording, only where the old text is unchanged. */
    public function rewordSuits(): void
    {
        DB::table('services')->where('slug', 'private-chef-services')
            ->where('suits', self::SUITS_OLD)
            ->update(['suits' => self::SUITS_NEW, 'suits_approved' => false]);
    }

    public function down(): void
    {
        DB::table('services')->where('slug', 'private-chef-services')
            ->where('suits', self::SUITS_NEW)
            ->update(['suits' => self::SUITS_OLD]);

        Schema::table('gallery', function (Blueprint $table) {
            $table->dropColumn(['consent_confirmed_at', 'consent_confirmed_by']);
        });

        Schema::dropIfExists('admin_audit_logs');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['has_allergies', 'anonymised_at']);
        });
    }
};
