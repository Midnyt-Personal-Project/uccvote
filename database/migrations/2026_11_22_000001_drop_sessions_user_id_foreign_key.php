<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Session rows are written for several guards (web users, candidates and
     * ticket holders). The "user_id" column cannot therefore be constrained to
     * users.id — candidate/ticket IDs are perfectly valid session owners but
     * are not users.
     */
    public function up(): void
    {
        $hasForeign = collect(Schema::getForeignKeys('sessions'))
            ->contains(fn (array $key) => in_array('user_id', $key['columns'] ?? [], true));

        if (! $hasForeign) {
            return;
        }

        Schema::table('sessions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
    }

    public function down(): void
    {
        // Candidate/ticket IDs would violate a users-only constraint. Clear
        // those before restoring it so the rollback itself cannot fail.
        $userIds = DB::table('users')->pluck('id');
        DB::table('sessions')
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', $userIds)
            ->update(['user_id' => null]);

        Schema::table('sessions', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }
};
