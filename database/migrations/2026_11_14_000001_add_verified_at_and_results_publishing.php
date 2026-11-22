<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - users.verified_at: when a voter was verified (public room shows today's verifications).
 * - election_coalitions.published_at/by: archived results stay private until an admin publishes them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable()->after('action');
        });

        Schema::table('election_coalitions', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable()->after('status');
            $table->unsignedBigInteger('published_by')->nullable()->after('published_at');
        });

        // Results archived before this change were already public.
        DB::table('election_coalitions')->update(['published_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('election_coalitions', function (Blueprint $table) {
            $table->dropColumn(['published_at', 'published_by']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('verified_at');
        });
    }
};
