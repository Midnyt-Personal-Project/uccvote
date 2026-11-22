<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Lets several elections run side by side and makes "skip" a real ballot option.
 *
 * - polls.poll_type becomes free text so new kinds of elections can be created.
 * - polls get an audience, an optional end date and an allow_skip switch.
 * - portfolios can be scoped to one poll and carry nomination rules.
 * - candidates get is_skip: one "Skip" candidate per poll + portfolio.
 * - votes get portfolio_id so one voter can only cast one choice per portfolio.
 * - nominees/tickets can be tied to a specific poll (election).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->string('poll_type', 100)->change();
            $table->date('end_date')->nullable()->after('start_date');
            $table->string('audience', 20)->nullable()->after('poll_type');
            $table->boolean('allow_skip')->default(true)->after('audience');
        });

        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropUnique('portfolios_name_unique');
        });

        Schema::table('portfolios', function (Blueprint $table) {
            $table->foreignId('poll_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->boolean('nomination_open')->default(false)->after('type');
            $table->boolean('requires_running_mate')->default(false)->after('nomination_open');
            $table->decimal('min_cgpa', 4, 2)->nullable()->after('requires_running_mate');
            $table->unsignedInteger('display_order')->default(0)->after('min_cgpa');
            $table->unique(['poll_id', 'name']);
            $table->index('name');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->boolean('is_skip')->default(false)->after('role');
            $table->index(['poll_id', 'portfolio_id']);
        });

        Schema::table('votes', function (Blueprint $table) {
            $table->foreignId('portfolio_id')->nullable()->after('candidate_id')->constrained()->nullOnDelete();
        });

        $this->backfillVotePortfolios();

        Schema::table('nominees', function (Blueprint $table) {
            $table->dropUnique('nominees_reg_number_unique');
        });

        Schema::table('nominees', function (Blueprint $table) {
            $table->foreignId('poll_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('portfolio_id')->nullable()->after('poll_id')->constrained()->nullOnDelete();
            $table->unique(['reg_number', 'poll_id']);
            $table->index('reg_number');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('poll_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->index('school_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('school_id');
            $table->index('email_verification_token');
            $table->index(['role', 'action']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['school_id']);
            $table->dropIndex(['email_verification_token']);
            $table->dropIndex(['role', 'action']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['school_id']);
            $table->dropConstrainedForeignId('poll_id');
        });

        Schema::table('nominees', function (Blueprint $table) {
            $table->dropUnique(['reg_number', 'poll_id']);
            $table->dropIndex(['reg_number']);
            $table->dropConstrainedForeignId('portfolio_id');
            $table->dropConstrainedForeignId('poll_id');
            $table->unique('reg_number');
        });

        Schema::table('votes', function (Blueprint $table) {
            if ($this->hasIndex('votes', 'votes_one_choice_per_portfolio')) {
                $table->dropUnique('votes_one_choice_per_portfolio');
            }
            $table->dropConstrainedForeignId('portfolio_id');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropIndex(['poll_id', 'portfolio_id']);
            $table->dropColumn('is_skip');
        });

        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropUnique(['poll_id', 'name']);
            $table->dropIndex(['name']);
            $table->dropConstrainedForeignId('poll_id');
            $table->dropColumn(['nomination_open', 'requires_running_mate', 'min_cgpa', 'display_order']);
            $table->unique('name');
        });

        Schema::table('polls', function (Blueprint $table) {
            $table->dropColumn(['end_date', 'audience', 'allow_skip']);
        });
    }

    /**
     * Fill votes.portfolio_id for existing ballots, then enforce one choice per
     * portfolio. If historic data already has duplicates the constraint is
     * skipped (and logged) rather than failing the deploy.
     */
    private function backfillVotePortfolios(): void
    {
        DB::statement('UPDATE votes SET portfolio_id = (SELECT candidates.portfolio_id FROM candidates WHERE candidates.id = votes.candidate_id) WHERE candidate_id IS NOT NULL');
        DB::statement('UPDATE votes SET portfolio_id = (SELECT MIN(portfolios.id) FROM portfolios WHERE portfolios.name = votes.poll_type) WHERE candidate_id IS NULL AND portfolio_id IS NULL');

        $duplicates = DB::table('votes')
            ->select('poll_id', 'user_id', 'portfolio_id')
            ->whereNotNull('portfolio_id')
            ->whereNotNull('user_id')
            ->groupBy('poll_id', 'user_id', 'portfolio_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($duplicates > 0) {
            Log::warning("votes: {$duplicates} voter/portfolio pairs have more than one ballot; one-choice-per-portfolio index not created. Clean them up and add the index manually.");

            return;
        }

        Schema::table('votes', function (Blueprint $table) {
            $table->unique(['poll_id', 'user_id', 'portfolio_id'], 'votes_one_choice_per_portfolio');
        });
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($i) => $i['name'] === $index);
    }
};
